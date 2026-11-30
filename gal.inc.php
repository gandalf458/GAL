<?php

declare(strict_types=1);

/**********************************************************************************
 *                                                                                *
 * gal.inc.php - the GAL Assembly Language engine: a tiny interpreter for GAL     *
 *                                                                                *
 * IMPLEMENTS GAL 1.1 (bumped only when the language itself changes)              *
 *                                                                                *
 * THE LANGUAGE                                                                   *
 *  - One statement per line. Everything after ';' is a comment.                  *
 *  - Mnemonics and names are case-insensitive.                                   *
 *  - A label is a name followed by a colon (LOOP:). It may share a line with an  *
 *    instruction or DAT, or sit on a line of its own to mark the next            *
 *    instruction (or the end of the program).                                    *
 *  - Names use letters, digits and underscores, and cannot start with a digit.   *
 *  - DAT declares a data cell, e.g. FOO: DAT 10. A DAT operand that is a name    *
 *    stores that cell's address (P: DAT TEXT), and a quoted string stores one    *
 *    cell per character with a trailing 0 (MSG: DAT "Hi"). Cells and labels      *
 *    can be referenced before they are declared.                                 *
 *  - An operand starting with '+', '-' or a digit is a constant and must be a    *
 *    valid whole number (LOD +5, SUB 1). Anything else is a cell or label name,  *
 *    written without a colon.                                                    *
 *  - PRN and PRC print exactly what they are given: no spaces or newlines are    *
 *    added. RDN reads the next whitespace-separated whole number; RDC reads the  *
 *    next character (0 when the input ends).                                     *
 *  - The instructions are defined by the ISA table in the Machine constructor.   *
 *                                                                                *
 **********************************************************************************/

// engine constants
const GAL_VERSION   = '1.1';            // the language this file implements (bump with the header line)
const MAX_STEPS     = 100000;
const NUMERIC_START = '/^[-+\d]/';             // operands starting like this are constants
const NAME_PATTERN  = '/^[A-Z_][A-Z0-9_]*$/';  // valid label and cell names (checked after upper-casing)
const DAT_DESC      = 'declare a data cell (label required), e.g. FOO: DAT 10';
const OPERAND_LABELS = [
  'none'  => 'none',
  'value' => 'cell or constant',
  'cell'  => 'cell',
  'label' => 'label',
];
const DAT_OPERAND = 'cell, constant or "text"';
const GAL_MAX = 2147483647;
const GAL_MIN = -2147483648;

class AsmError extends Exception {}

// ---------------------------------------------------------------------------
// Helpers
// ---------------------------------------------------------------------------

// Escape a string for safe output into the HTML page
function e(string $s): string
{
  return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Parse a whole number such as 42, +10 or -3. Null if malformed or out of range
function parseInt(string $s): ?int
{
  $s = preg_replace('/^([+-]?)0+(?=\d)/', '$1', $s);
  $n = filter_var($s, FILTER_VALIDATE_INT, ['options' => ['min_range' => GAL_MIN, 'max_range' => GAL_MAX]]);
  return $n === false ? null : $n;
}

// ---------------------------------------------------------------------------
// Input
// ---------------------------------------------------------------------------

/**
 * The characters RDN and RDC consume. Built from a fixed string (browser),
 * a refill callback that supplies more text on demand (terminal), or both.
 */
class InputStream
{
  /** @var string[] */
  private array $chars;

  private int $pos = 0;  // index of the next unread character

  /** @param Closure|null $refill returns the next chunk of text, or null at end of input */
  public function __construct(string $text = '', private ?Closure $refill = null)
  {
    $this->chars = mb_str_split($text);
  }

  // Make sure a character is available, asking the refill callback if need be
  private function fill(): bool
  {
    while ($this->pos >= count($this->chars) && $this->refill !== null) {
      $more = ($this->refill)();
      if ($more === null) {
        $this->refill = null;  // end of input
      } else {
        $this->chars = mb_str_split($more);
        $this->pos   = 0;
      }
    }
    return $this->pos < count($this->chars);
  }

  // The next character's code, or 0 when the input has ended
  public function char(): int
  {
    return $this->fill() ? mb_ord($this->chars[$this->pos++]) : 0;
  }

  // The next whitespace-separated whole number
  public function int(): int
  {
    while ($this->fill() && ctype_space($this->chars[$this->pos])) {
      $this->pos++;  // skip separators between values
    }
    if (!$this->fill()) {
      throw new AsmError('RDN executed, but there is no more input');
    }
    $token = '';
    while ($this->fill() && !ctype_space($this->chars[$this->pos])) {
      $token .= $this->chars[$this->pos++];
    }
    return parseInt($token) ?? throw new AsmError("RDN executed, but '$token' is not a whole number");
  }
}

// ---------------------------------------------------------------------------
// The machine
// ---------------------------------------------------------------------------

class Machine
{
  /** @var array<int, array{op:string, arg:string|int|null, kind:?string, line:int}> */
  private array $code = [];

  /** @var array<string, int> code labels -> index into $code */
  private array $labels = [];

  /** @var array<int, int> memory: cell address (declaration order) -> value */
  private array $mem = [];

  /** @var array<string, int> data cell names -> addresses */
  private array $cellIndex = [];

  /** @var array<int, ?string> cell address -> name (null for string-literal characters) */
  private array $cellNames = [];

  /** @var array<string, array{target:string, line:int}> DAT name-operands, resolved after parsing */
  private array $datRefs = [];

  private int  $acc    = 0;      // the accumulator
  private int  $pc     = 0;      // program counter: index of the next instruction in $code
  private int  $steps  = 0;
  private bool $halted = false;

  private InputStream $input;           // what RDN and RDC read from
  private string      $output = '';     // everything PRN and PRC printed
  private bool        $afterCR = false;  // was the last character printed a 13?
  private ?Closure    $outputHandler = null;  // also told about each write, if set
  private ?Closure    $stepHandler   = null;  // told about each instruction, for step displays
  private ?array $written = null;       // [address, value] of the cell just written, for the step trace

  /** @var array<string, array{operand:string, desc:string, exec:Closure}> the language definition */
  private array $isa;

  public function __construct()
  {
    $this->input = new InputStream();  // empty until setInput() is called

    // =====================================================================
    // The ISA table - the single source of truth for the whole language.
    // To add an instruction: add one entry here, and nowhere else.
    //   operand - what the instruction takes:
    //     'value' : a cell name or an immediate constant (LOD FOO / LOD +5)
    //     'cell'  : a data cell name (STO FOO)
    //     'label' : a code label (JMP LOOP)
    //     'none'  : no operand (PRN, HLT)
    //   exec    - a closure saying what the instruction does when it runs
    //   desc    - human-readable description (shown in the browser page)
    // (PHP constants cannot hold closures, so the table is built here.)
    // =====================================================================
    $this->isa = [
      'CLR' => [
        'operand' => 'none', 'desc' => 'clear the accumulator',
        'exec' => fn () => $this->acc = 0,
      ],
      'LOD' => [
        'operand' => 'value', 'desc' => 'load the accumulator from a cell or with a constant',
        'exec' => fn (int $v) => $this->acc = $v,
      ],
      'STO' => [
        'operand' => 'cell', 'desc' => 'store the accumulator into a data cell',
        'exec' => fn (string $c) => $this->store($this->cellIndex[$c], $this->acc),
      ],
      'LDX' => [
        'operand' => 'cell', 'desc' => 'load the accumulator from the cell a pointer points to',
        'exec' => fn (string $c) => $this->acc = $this->mem[$this->follow($this->mem[$this->cellIndex[$c]], 'LDX')],
      ],
      'STX' => [
        'operand' => 'cell', 'desc' => 'store the accumulator into the cell a pointer points to',
        'exec' => fn (string $c) => $this->store($this->follow($this->mem[$this->cellIndex[$c]], 'STX'), $this->acc),
      ],
      'SWP' => [
        'operand' => 'cell', 'desc' => 'swap the accumulator and a data cell',
        'exec' => function (string $c): void {
          $temp = $this->mem[$this->cellIndex[$c]];
          $this->store($this->cellIndex[$c], $this->acc);
          $this->acc = $temp;
        },
      ],
      'ADD' => [
        'operand' => 'value', 'desc' => 'add a cell or constant to the accumulator',
        'exec' => fn (int $v) => $this->setAcc($this->acc + $v),
      ],
      'SUB' => [
        'operand' => 'value', 'desc' => 'subtract a cell or constant from the accumulator',
        'exec' => fn (int $v) => $this->setAcc($this->acc - $v),
      ],
      'INC' => [
        'operand' => 'none', 'desc' => 'add 1 to the accumulator',
        'exec' => fn () => $this->setAcc($this->acc + 1),
      ],
      'DEC' => [
        'operand' => 'none', 'desc' => 'subtract 1 from the accumulator',
        'exec' => fn () => $this->setAcc($this->acc - 1),
      ],
      'NEG' => [
        'operand' => 'none', 'desc' => 'negate the value in the accumulator',
        'exec' => fn () => $this->setAcc(-$this->acc),
      ],
      'MUL' => [
        'operand' => 'value', 'desc' => 'multiply the accumulator by a cell or constant',
        'exec' => fn (int $v) => $this->setAcc($this->acc * $v),
      ],
      'DIV' => [
        'operand' => 'value', 'desc' => 'divide the accumulator by a cell or constant',
        'exec' => fn (int $v) => $this->setAcc(intdiv($this->acc, $v)),
      ],
      'MOD' => [
        'operand' => 'value', 'desc' => 'modulo divide the accumulator by a cell or constant',
        'exec' => fn (int $v) => $this->setAcc($this->acc % $v),
      ],
      'RDN' => [
        'operand' => 'none', 'desc' => 'read a number into the accumulator (error if no number remains)',
        'exec' => fn () => $this->acc = $this->input->int(),
      ],
      'RDC' => [
        'operand' => 'none', 'desc' => 'read the next character into the accumulator (0 when input ends)',
        'exec' => fn () => $this->acc = $this->input->char(),
      ],
      'PRN' => [
        'operand' => 'none', 'desc' => 'output the accumulator as a number',
        'exec' => fn () => $this->emit((string)$this->acc),
      ],
      'PRC' => [
        'operand' => 'none', 'desc' => 'output the accumulator as a character',
        'exec' => function (): void {
          $char = mb_chr($this->acc);
          if ($char === false) {
            throw new AsmError("{$this->acc} is not a valid character code");
          }
          $this->emit($char);
        },
      ],
      'JMP' => [
        'operand' => 'label', 'desc' => 'jump to a code label',
        'exec' => fn (int $i) => $this->pc = $i,
      ],
      'JEZ' => [
        'operand' => 'label', 'desc' => 'jump to a code label if the accumulator is zero',
        'exec' => $this->jumpIf(fn (int $a): bool => $a === 0),
      ],
      'JNZ' => [
        'operand' => 'label', 'desc' => 'jump to a code label if the accumulator is not zero',
        'exec' => $this->jumpIf(fn (int $a): bool => $a !== 0),
      ],
      'JLZ' => [
        'operand' => 'label', 'desc' => 'jump to a code label if the accumulator is less than zero',
        'exec' => $this->jumpIf(fn (int $a): bool => $a < 0),
      ],
      'JGZ' => [
        'operand' => 'label', 'desc' => 'jump to a code label if the accumulator is greater than zero',
        'exec' => $this->jumpIf(fn (int $a): bool => $a > 0),
      ],
      'HLT' => [
        'operand' => 'none', 'desc' => 'stop execution',
        'exec' => fn () => $this->halted = true,
      ],
      'NOP' => [
        'operand' => 'none', 'desc' => 'do nothing',
        'exec' => fn () => null,
      ],
    ];
  }

  // Where RDN and RDC read from
  public function setInput(InputStream $input): void
  {
    $this->input = $input;
  }

  // Called with each piece of text as it is printed (e.g. to stream it to a terminal)
  public function setOutputHandler(Closure $handler): void
  {
    $this->outputHandler = $handler;
  }

  // Called with each instruction as it completes (or fails), for step-by-step
  // displays. Receives the instruction, the accumulator and program counter
  // after it ran, and whether it failed.
  public function setStepHandler(Closure $handler): void
  {
    $this->stepHandler = $handler;
  }

  // Everything printed so far - still available if the program then fails
  public function output(): string
  {
    return $this->output;
  }

  /**
   * Parse the source and prepare the machine. Throws AsmError on bad
   * syntax or references to undeclared cells or labels.
   */
  public function load(string $source): void
  {
    foreach (explode("\n", $source) as $n => $raw) {
      $lineNo = $n + 1;
      $line   = trim(explode(';', $raw, 2)[0]);
      if ($line === '') {
        continue;
      }
      $tokens = preg_split('/\s+/', $line);

      // The first token is a label if it ends with a colon (exactly one).
      $first = strtoupper($tokens[0]);
      $label = str_ends_with($first, ':') ? substr($first, 0, -1) : null;
      $rest  = array_slice($tokens, $label === null ? 0 : 1);
      if ($label !== null) {
        if ($label === '') {
          throw new AsmError("Line $lineNo: a label needs a name before its colon");
        }
        $this->validName($label, $lineNo);
        $this->claim($label, $lineNo);
      }

      // A label on a line of its own marks whatever comes next.
      if ($rest === []) {
        $this->labels[$label] = count($this->code);
        continue;
      }

      $op = strtoupper($rest[0]);
      if (!$this->isMnemonic($op)) {
        $hint = match (true) {
          ($rest[1] ?? null) === ':' => " - there must be no space before a label's colon",
          str_contains($op, ':')     => " - put a space after the label's colon",
          default                    => " (labels end with ':')",
        };
        throw new AsmError("Line $lineNo: '$op' is not a mnemonic$hint");
      }

      $arg = $rest[1] ?? null;

      // DAT is a directive, not an instruction: it declares a data cell.
      if ($op === 'DAT') {
        if ($label === null) {
          throw new AsmError("Line $lineNo: DAT requires a label, e.g. 'FOO: DAT 10'");
        }

        // A quoted string: one cell per character plus a trailing 0. Matched
        // against the whole line, because the text may contain spaces.
        if (str_contains($line, '"')) {
          $text = substr($line, strpos($line, '"') + 1);
          if (!str_ends_with($text, '"')) {
            throw new AsmError("Line $lineNo: the string needs a closing quote");
          }
          $text = substr($text, 0, -1);
          if (str_contains($text, '"')) {
            throw new AsmError("Line $lineNo: a DAT string cannot contain a quote character");
          }
          foreach ([...mb_str_split($text), ''] as $i => $char) {
            $this->allocCell($i === 0 ? $label : null, $char === '' ? 0 : mb_ord($char));
          }
          continue;
        }

        // A name operand: store that cell's address. Resolved after the parse
        // loop, because cells may be referenced before they are declared.
        if ($arg !== null && preg_match(NUMERIC_START, $arg) !== 1) {
          $this->validName(strtoupper($arg), $lineNo);
          $this->datRefs[$label] = ['target' => strtoupper($arg), 'line' => $lineNo];
          $this->allocCell($label, 0);
          continue;
        }

        $value = 0; // declared but not initialised
        if ($arg !== null) {
          $value = parseInt($arg)
            ?? throw new AsmError("Line $lineNo: '$arg' is not a valid DAT value (expected an integer like 10 or -3)");
        }
        $this->allocCell($label, $value);
        continue;
      }

      if (isset($rest[2])) {
        throw new AsmError("Line $lineNo: too many operands for $op");
      }

      // Everything else is checked against its entry in the ISA table.
      $spec = $this->isa[$op];
      $kind = null;
      if ($spec['operand'] === 'none') {
        if ($arg !== null) {
          throw new AsmError("Line $lineNo: $op takes no operand");
        }
      } else {
        if ($arg === null) {
          throw new AsmError("Line $lineNo: $op requires an operand, e.g. '$op FOO' or '$op +5'");
        }
        if (preg_match(NUMERIC_START, $arg) === 1) {
          if ($spec['operand'] !== 'value') {
            $noun = $spec['operand'] === 'label' ? 'a label' : 'a cell name';
            throw new AsmError("Line $lineNo: $op needs $noun, not the constant '$arg'");
          }
          $kind = 'imm'; // immediate constant: LOD +5, ADD -1
          $arg  = parseInt($arg)
            ?? throw new AsmError("Line $lineNo: '$arg' is not a valid integer (or is out of range)");
        } else {
          $kind = $spec['operand']; // 'value' (a cell name), 'cell' or 'label'
          $arg  = strtoupper($arg);
          $this->validName($arg, $lineNo);
        }
      }

      if ($label !== null) {
        $this->labels[$label] = count($this->code);
      }
      $this->code[] = ['op' => $op, 'arg' => $arg, 'kind' => $kind, 'line' => $lineNo];
    }

    // A program with no instructions (only comments, blank lines or DAT lines)
    // has nothing to run - reject it rather than silently do nothing.
    if ($this->code === []) {
      throw new AsmError('The program contains no instructions');
    }

    // Every cell and label is known now, so check all references up front.
    foreach ($this->code as $ins) {
      $problem = match ($ins['kind']) {
        'cell', 'value' => isset($this->cellIndex[$ins['arg']])
          ? null : "'{$ins['arg']}' was never declared with DAT",
        'label' => isset($this->labels[$ins['arg']])
          ? null : "there is no label '{$ins['arg']}' to jump to",
        default => null,
      };
      if ($problem !== null) {
        throw new AsmError("Line {$ins['line']}: $problem");
      }
    }

    // DAT name-operands can now be resolved: every cell has its address.
    foreach ($this->datRefs as $cell => ['target' => $target, 'line' => $lineNo]) {
      if (!isset($this->cellIndex[$target])) {
        throw new AsmError("Line $lineNo: '$target' is not a data cell - DAT can only store the address of a cell declared with DAT");
      }
      $this->mem[$this->cellIndex[$cell]] = $this->cellIndex[$target];
    }

    // Give the unnamed characters of string literals display names for the
    // memory dump, e.g. TEXT+1 for the second character of TEXT.
    $last = null;
    foreach ($this->cellNames as $i => $name) {
      if ($name !== null) {
        $last = $name;
      } else {
        $this->cellNames[$i] = $last . '+' . ($i - $this->cellIndex[$last]);
      }
    }
  }

  /**
   * Execute the loaded program. Throws AsmError on bad state; returning
   * normally means either HLT was hit or the code ran off the end.
   */
  public function run(): void
  {
    $limit = count($this->code);
    while (!$this->halted && $this->pc < $limit) {
      if (++$this->steps > MAX_STEPS) {
        throw new AsmError('Line ' . $this->code[$this->pc]['line'] . ': execution exceeded '
          . MAX_STEPS . ' steps - runaway program?');
      }
      $at  = $this->pc;
      $ins = $this->code[$this->pc++];
      $this->written = null;
      try {
        $this->execute($ins);
        if ($this->stepHandler !== null) {
          $write = $this->written === null ? null : [$this->cellNames[$this->written[0]], $this->written[1]];
          ($this->stepHandler)($ins, $this->acc, $this->pc, false, $write);
        }
      } catch (AsmError | ArithmeticError $e) {
        // Leave the program counter on the instruction that failed, and tag
        // the error (including division by zero) with its source line.
        $this->pc = $at;
        if ($this->stepHandler !== null) {
          ($this->stepHandler)($ins, $this->acc, $this->pc, true, null);
        }
        throw new AsmError("Line {$ins['line']}: {$e->getMessage()}");
      }
    }
  }

  /** @return array<string, int> a snapshot of every data cell, in declaration order */
  public function cells(): array
  {
    $out = [];
    foreach ($this->mem as $addr => $value) {
      $out[$this->cellNames[$addr]] = $value;
    }
    return $out;
  }

  // The accumulator and program counter, for front-panel displays
  public function acc(): int
  {
    return $this->acc;
  }

  // The number (counting from 0) of the next instruction to run - or, after
  // an error, of the instruction that failed. Comments, labels and DAT lines
  // are not instructions, so this is not a source line number.
  public function pc(): int
  {
    return $this->pc;
  }

  // True once the program has halted or run off the end of the code
  public function finished(): bool
  {
    return $this->halted || ($this->code !== [] && $this->pc >= count($this->code));
  }

  /** @return array<string, array{operand:string, desc:string}> mnemonic => operand kind and description, for reference pages */
  public function instructionSet(): array
  {
    return array_map(
      fn (array $spec): array => array_diff_key($spec, ['exec' => true]),
      $this->isa
    );
  }

  /** @param array{op:string, arg:string|int|null, kind:?string, line:int} $ins */
  private function execute(array $ins): void
  {
    $spec = $this->isa[$ins['op']];

    // Resolve the operand the way the instruction's ISA entry says to,
    // then hand it to the instruction's closure.
    $args = match ($spec['operand']) {
      'value' => [$ins['kind'] === 'imm' ? $ins['arg'] : $this->mem[$this->cellIndex[$ins['arg']]]],
      'cell'  => [$ins['arg']],                // a cell name (e.g. STO writes through it)
      'label' => [$this->labels[$ins['arg']]], // the instruction index the jump targets
      'none'  => [],
    };
    ($spec['exec'])(...$args);
  }

  private function isMnemonic(string $op): bool
  {
    return isset($this->isa[$op]) || $op === 'DAT';
  }

  // Throw unless an (upper-cased) label, cell or operand name is well formed
  private function validName(string $name, int $lineNo): void
  {
    if (preg_match(NAME_PATTERN, $name) !== 1) {
      $hint = str_ends_with($name, ':')
        ? " (write a label's colon once, where it is declared - not where it is used)"
        : '';
      throw new AsmError("Line $lineNo: '$name' is not a valid name - use letters, digits and "
        . "underscores, not starting with a digit$hint");
    }
  }

  // Throw if a name is already used by a data cell or a code label
  private function claim(string $name, int $lineNo): void
  {
    if (isset($this->cellIndex[$name]) || isset($this->labels[$name])) {
      throw new AsmError("Line $lineNo: '$name' is declared more than once");
    }
  }

  // Allocate one cell and return its address ($name is null for the unnamed
  // characters of a string literal)
  private function allocCell(?string $name, int $value): int
  {
    if ($name !== null) {
      $this->cellIndex[$name] = count($this->mem);
    }
    $this->cellNames[] = $name;
    $this->mem[] = $value;
    return count($this->mem) - 1;
  }

  // Write a cell, remembering it for the step trace
  private function store(int $addr, int $value): void
  {
    $this->mem[$addr] = $value;
    $this->written = [$addr, $value];
  }

  // Follow a pointer: the value in a pointer cell is the address of another
  // cell. Throws if it points outside memory.
  private function follow(int $addr, string $op): int
  {
    if ($addr < 0 || $addr >= count($this->mem)) {
      throw new AsmError("$op followed its pointer to address $addr, but the machine has only "
        . count($this->mem) . ' cells');
    }
    return $addr;
  }

  private function emit(string $text): void
  {
    // Line breaks: 13 starts a new line, and so does 10, except directly after
    // a 13, so the traditional 13/10 pair is a single break.
    if ($text === "\r") {
      $text = "\n";
      $this->afterCR = true;
    } elseif ($text === "\n" && $this->afterCR) {
      $this->afterCR = false;
      return;                      // the second half of a CR/LF pair
    } else {
      $this->afterCR = false;
    }

    $this->output .= $text;
    if ($this->outputHandler !== null) {
      ($this->outputHandler)($text);
    }
  }

  // Set the accumulator, rejecting results that overflowed into a float
  private function setAcc(int|float $value): void
  {
    if (!is_int($value) || $value < GAL_MIN || $value > GAL_MAX) {
      throw new AsmError('arithmetic overflow');
    }
    $this->acc = $value;
  }

  // Build a conditional jump from a test on the accumulator
  private function jumpIf(Closure $test): Closure
  {
    return function (int $index) use ($test): void {
      if ($test($this->acc)) {
        $this->pc = $index;
      }
    };
  }
}
