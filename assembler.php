<?php

declare(strict_types=1);

require_once __DIR__ . '/gal.inc.php';

/**********************************************************************************
 * assembler.php - CLI and web playground for the GAL engine (gal.inc.php)        *
 *                                                                                *
 * The language itself - its syntax, rules and instruction set - is defined in    *
 * gal.inc.php. This file only runs programs and presents the results.            *
 * Requires PHP 8.0+ with the mbstring extension.                                 *
 **********************************************************************************/

// Limits for the public playground (web mode only), to keep a request cheap
const MAX_SOURCE_CHARS = 20000;
const MAX_INPUT_CHARS  = 5000;
const MAX_TRACE_STEPS  = 2000;

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

// A request parameter as a string (guards against ?field[]=... arriving as an array)
function param(array $from, string $key, string $default = ''): string
{
  $value = $from[$key] ?? null;
  return is_string($value) ? $value : $default;
}

// Some HTML content with a tooltip. $html is trusted markup; $tip is plain text.
// $class optionally adds a modifier class, e.g. tip('Program:', '...', 'flip').
function tip(string $html, string $tip, string $class = ''): string
{
  return '<span class="tooltip' . ($class !== '' ? " $class" : '') . '" tabindex="0">' . $html
    . '<span class="tooltiptext">' . e($tip) . '</span></span>';
}

// A row of lamps showing the low $bits of a value
function lamps(int $value, int $bits): string
{
  $bin = str_pad(decbin($value), $bits, '0', STR_PAD_LEFT);
  if (strlen($bin) > $bits) {
    $bin = substr($bin, -$bits);  // the panel shows the low $bits
  }
  $html = '';
  foreach (str_split($bin) as $bit) {
    $html .= '<span class="lamp' . ($bit === '1' ? ' on' : '') . '"></span>';
  }
  return $html;
}

// ---------------------------------------------------------------------------
// Programs
// ---------------------------------------------------------------------------

// The built-in demo: the sample program the language was sketched with.
const DEMO_PROGRAM = <<<'ASM'
; Demo program. Run this program or enter your own program and run it

        LOD FOO    ; load foo into the accumulator
        ADD BAR    ; add the contents of bar
        STO FOOBAR ; store the answer in foobar
        PRN        ; print the answer
        HLT        ; stop

FOO:    DAT 10     ; initialise foo
BAR:    DAT 8      ; initialise bar
FOOBAR: DAT        ; data cell not initialised
ASM;

// ---------------------------------------------------------------------------
// CLI mode:  php assembler.php [program] [--memory]
// ---------------------------------------------------------------------------

if (PHP_SAPI === 'cli') {
  $args  = array_slice($argv, 1);
  $flags = array_values(array_filter($args, fn ($a) => str_starts_with($a, '--')));
  $files = array_values(array_diff($args, $flags));

  if (array_diff($flags, ['--memory']) !== [] || count($files) > 1) {
    fwrite(STDERR, "Usage: php assembler.php [program] [--memory]\n");
    exit(2);
  }

  if ($files !== []) {
    $source = @file_get_contents($files[0]);
    if ($source === false) {
      fwrite(STDERR, "Cannot read file: {$files[0]}\n");
      exit(1);
    }
  } else {
    $source = DEMO_PROGRAM;
  }

  $machine = new Machine();

  // Print as the program runs, so output survives a later error.
  $machine->setOutputHandler(function (string $text): void {
    echo $text;
  });

  // RDN and RDC read from the terminal, a line at a time, whenever they need more.
  $machine->setInput(new InputStream(refill: function (): ?string {
    echo 'Input: ';
    $line = fgets(STDIN);
    return $line === false ? null : $line;
  }));

  $error = null;
  try {
    $machine->load($source);
    $machine->run();
  } catch (AsmError $e) {
    $error = $e->getMessage();
  }

  // Finish a partial last line (e.g. after PRC) before anything else is printed.
  $printed = $machine->output();
  if ($printed !== '' && !str_ends_with($printed, "\n")) {
    echo "\n";
  }

  if ($error !== null) {
    fwrite(STDERR, "Error: $error\n");
    exit(1);
  }

  if (in_array('--memory', $flags, true)) {
    echo "\nMemory:\n";
    foreach ($machine->cells() as $name => $value) {
      echo "  $name = $value\n";
    }
  }
  exit(0);
}

// ---------------------------------------------------------------------------
// Web mode:  php -S localhost:8000
// then open http://localhost:8000 in a browser.
// ---------------------------------------------------------------------------

$machine    = new Machine();
$submitted  = $_SERVER['REQUEST_METHOD'] === 'POST';
$inputs     = param($_POST, 'inputs');
$dumpMemory = isset($_POST['memory']);
$error      = null;
$notice     = null;
$trace      = null;   // the step-by-step run trace, for single-step replay (web mode)

if ($submitted) {
  // The form's own source (which the user may have edited) always wins.
  $source = param($_POST, 'source', DEMO_PROGRAM);
} else {
  // A link can pre-load a program: assembler.php?pgm=name.asm loads a
  // sample from the programs folder, assembler.php?ex=name.asm an
  // exercise from the exercises folder (both sit beside this file). The
  // folders below are the whitelist - a link can never load a program
  // from anywhere else.
  $folders = [
    'pgm' => ['programs', 'programs folder'],
    'ex'  => ['exercises', 'exercises folder'],
  ];
  foreach ($folders as $param => [$dir, $label]) {
    $file = basename(param($_GET, $param));
    if ($file === '') {
      continue;               // this parameter was not on the link
    }
    if (preg_match('/\.asm$/i', $file) !== 1) {
      $notice = "Only .asm programs can be loaded.";
    } elseif (!is_file(__DIR__ . "/$dir/$file")) {
      $notice = "No program called '$file' was found in the $label.";
    } elseif (($text = file_get_contents(__DIR__ . "/$dir/$file")) === false) {
      $notice = "Program '$file' could not be read.";
    } else {
      $source = $text;
    }
    break;                   // at most one parameter is honoured
  }
}
$source ??= DEMO_PROGRAM;   // plain GET, or any failure: the demo

if ($submitted) {
  try {
    if (mb_strlen($source) > MAX_SOURCE_CHARS) {
      throw new AsmError('That program is too long for the playground (the limit is '
        . number_format(MAX_SOURCE_CHARS) . ' characters)');
    }
    if (mb_strlen($inputs) > MAX_INPUT_CHARS) {
      throw new AsmError('That input is too long for the playground (the limit is '
        . number_format(MAX_INPUT_CHARS) . ' characters)');
    }
    $machine->setInput(new InputStream($inputs));  // one shared stream for RDN and RDC
    $machine->load($source);

    // Record a trace of the run for the replay stepper: the cells as they
    // stood before execution, every step, and every chunk of output tagged
    // with the step that printed it.
    $initialCells = $machine->cells();
    $steps  = [];
    $chunks = [];
    $stepCount = 0;
    $machine->setOutputHandler(function (string $text) use (&$chunks, &$stepCount): void {
      $chunks[] = [$stepCount, $text];
    });
    $machine->setStepHandler(function (array $ins, int $acc, int $pc, bool $failed, ?array $write) use (&$steps, &$stepCount): void {
      if (count($steps) < MAX_TRACE_STEPS) {
        $steps[] = [$ins['line'], $ins['op'], (string)($ins['arg'] ?? ''), $acc, $pc, $failed, $write];
      }
      $stepCount++;  // always counts, so output stays tagged correctly when capped
    });

    $machine->run();
  } catch (AsmError $e) {
    $error = $e->getMessage();
  }

  // Assemble the trace, but only if the run was actually reached: a cap
  // violation (source/input too long) fails before any step exists.
  if (isset($initialCells)) {
    $trace = [
      'cells'  => $initialCells,
      'steps'  => $steps,
      'output' => $chunks,
      'total'  => $stepCount,
      'error'  => $error,
    ];
  }
}

$instructionCount = count($machine->instructionSet());
$haltClass        = $error !== null ? 'on red' : ($machine->finished() ? 'on amber' : '');
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>GAL <?= GAL_VERSION ?> Assembler - Learn Assembly Language Online</title>
<link rel="stylesheet" href="css/gal.css?v=4">
<meta name="description" content="Write, run and single-step assembly language programs in your browser. GAL has one accumulator, <?= $instructionCount ?> instructions, a front panel and a free user manual">
<link rel="canonical" href="https://www.compassion-in-business.co.uk/learning/assembler.php">
<meta property="og:title" content="GAL <?= GAL_VERSION ?> Assembler - Learn Assembly Language Online">
<meta property="og:description" content="Write, run and single-step assembly language programs in your browser. GAL has one accumulator, <?= $instructionCount ?> instructions, a lamp front panel and a free user manual">
<meta property="og:type" content="website">
<meta property="og:url" content="https://www.compassion-in-business.co.uk/learning/assembler.php">
<meta property="og:site_name" content="Learn Assembly Language Programming Online">
<meta property="og:image" content="https://www.compassion-in-business.co.uk/learning/images/gal-og2.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="GAL logo: a wizard cat consulting a book of spells">
<meta property="og:locale" content="en_GB">
<meta name="twitter:card" content="summary_large_image">
</head>
<body>
<h1>GAL <?= GAL_VERSION ?> - Assembly Language Playground</h1>

<p class="smal">New to GAL? Read <a href="learn-gal.php">the introduction</a> or <a href="gal-manual.php">the user manual</a>, or try <a href="gal-ex.php">the exercises</a>.</p>
<?php
$dir = 'programs';
$items = glob($dir.'/*.asm');
if ($items) {
  echo '<p class="samples smal">Sample programs: ';
  $first = true;
  foreach ($items as $item) {
    $pgmname = basename($item);
    if (!$first) echo ' · ';
    $first = false;
    echo '<a href="?pgm=', rawurlencode($pgmname), '">', htmlspecialchars(pathinfo($pgmname, PATHINFO_FILENAME)), '</a>';
  }
  echo "</p>\n";
}
?>

<?php if ($notice !== null): ?>
  <p class="notice"><?= e($notice) ?></p>
<?php endif; ?>

<form method="post" id="form">
  <label for="source"><?= tip('Program:', 'The box below is for your program code. You can run and amend the program shown, or you may delete it and enter your own code.', 'flip') ?></label>
  <textarea id="source" name="source" rows="10" spellcheck="false"><?= e($source) ?></textarea>
  <p>
    <label class="inline-label">
      <input type="checkbox" name="memory" <?= $dumpMemory ? 'checked' : '' ?>>
      <?= tip('dump data cells after running', 'After the program halts, list every data cell and its value') ?>
    </label>
  </p>
  <label for="inputs"><?= tip('Input stream:', 'Enter your input below if there is any. If your input is a series of numbers remember to enter 0 to terminate the list.') ?></label>
  <textarea id="inputs" name="inputs" rows="3" spellcheck="false"><?= e($inputs) ?></textarea>
  <button type="submit" id="runBtn" title="Run (Ctrl+Enter or Cmd+Enter)">Run</button>
  <div id="shareRow">
    <button type="button" id="share" title="Share a program: your code is encoded in the link, nothing is stored on the server">Copy share link</button>
    <span id="shareMsg" aria-live="polite"></span>
  </div>
</form>

<div class="panel-holder">
  <img class="panel-logo" src="images/gal-green-sm.png" alt="GAL logo: a wizard cat consulting a book of spells">
  <p class="panel" id="accPanel"><?= tip('ACC: ' . lamps($machine->acc(), 16) . ' ' . e((string)$machine->acc()),
    'The accumulator: the lights show its lowest 16 bits; the decimal value is always exact') ?></p>
  <p class="panel" id="pcPanel"><?= tip('PC : ' . lamps($machine->pc(), 8) . ' ' . e((string)$machine->pc()),
    'The program counter: the number of the next instruction to run, counting from 0 (ignoring comments, labels and DAT lines). The lights show its lowest 8 bits') ?></p>
  <p class="panel" id="haltPanel"><?= tip('HALT: <span class="lamp ' . $haltClass . '"></span>',
    'The HALT light shows dark: not finished, amber: halted correctly, red: program error') ?></p>
</div>

<?php if ($submitted): ?>
  <?php if ($machine->output() !== ''): ?>
    <label for="output"><?= tip('Output:', 'Here is the output from your program. Is it what you expected? :)') ?></label>
    <textarea id="output" rows="8" readonly spellcheck="false"><?= e(rtrim(str_replace("\x07", '', $machine->output()), "\n")) ?></textarea>
  <?php elseif ($error === null): ?>
    <p id="emptyOut">(nothing was printed)</p>
  <?php endif; ?>
  <?php if ($error !== null): ?>
    <div id="errorBox">
      <h2>Error</h2>
      <p class="error"><?= e($error) ?></p>
    </div>
  <?php elseif ($dumpMemory): ?>
    <p class="finmem"><?= tip('Memory:', 'Every DAT cell and the value it holds') ?></p>
    <pre id="memdump"><?php
      foreach ($machine->cells() as $name => $value) {
        echo e(" $name = $value\n");
      }
    ?></pre>
  <?php endif; ?>
<?php endif; ?>

<h2>Instruction set</h2>
<table>
  <?php foreach ($machine->instructionSet() as $op => $spec): ?>
    <tr>
      <th><?= e($op) ?></th>
      <td><?= e(OPERAND_LABELS[$spec['operand']]) ?></td>
      <td><?= e($spec['desc']) ?></td>
    </tr>
  <?php endforeach; ?>
  <tr>
    <th>DAT</th>
    <td><?= e(DAT_OPERAND) ?></td>
    <td><?= e(DAT_DESC) ?></td>
  </tr>
</table>
<?php include 'inc/footer.inc.php'; ?>

<?php if ($trace !== null): ?>
<script id="trace" type="application/json"><?= json_encode($trace, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php endif; ?>

<script src="js/gal.js?v=2"></script>
<script src="js/share.js"></script>
</body>
</html>
