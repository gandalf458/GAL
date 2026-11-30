<?php
require_once __DIR__ . '/gal.inc.php';

$machine = new Machine();
$isa     = $machine->instructionSet();
$instructionCount = count($isa);
$words = class_exists('NumberFormatter')
  ? (new NumberFormatter('en_GB', NumberFormatter::SPELLOUT))->format($instructionCount)
  : (string) $instructionCount;
?>
<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>GAL Assembly Language - User Manual</title>
<link rel="stylesheet" href="css/styles.css?v=1">
<meta name="description" content="The complete GAL manual: writing programs, numbers and the accumulator, running programs, and the full instruction set with all <?= $instructionCount ?> instructions.">
<link rel="canonical" href="https://www.compassion-in-business.co.uk/learning/gal-manual.php">
<meta property="og:title" content="GAL Assembly Language - User Manual">
<meta property="og:description" content="The complete GAL manual: writing programs, numbers and the accumulator, running programs, and the full instruction set with all <?= $instructionCount ?> instructions.">
<meta property="og:type" content="website">
<meta property="og:url" content="https://www.compassion-in-business.co.uk/learning/gal-manual.php">
<meta property="og:site_name" content="Learn Assembly Language Programming Online">
<meta property="og:image" content="https://www.compassion-in-business.co.uk/learning/images/gal-og2.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="GAL logo: a wizard cat consulting a book of spells">
<meta property="og:locale" content="en_GB">
<meta name="twitter:card" content="summary_large_image">
</head>
<body>
<div class="container">
  <?php include __DIR__ . '/inc/header.inc.php'; ?>
  <main class="with-toc">
  <nav class="toc" aria-label="On this page">
    <p class="toc-title">On this page</p>
    <ol>
      <li><a href="#intro">Introduction</a></li>
      <li><a href="#writing">Writing a GAL Program</a></li>
      <li><a href="#numbers">Numbers</a></li>
      <li><a href="#pointers">Text and Pointers</a></li>
      <li><a href="#running">Running a Program</a></li>
      <li><a href="#inset">The Instruction Set</a></li>
      <li><a href="#charcod">Character Codes</a></li>
    </ol>
  </nav>

  <div class="content">
    <h1>GAL: GAL Assembly Language</h1>
    <h2>User Manual</h2>

    <h3 id="intro">1. Introduction</h3>
    <p>GAL is a small programming language for a small machine: one accumulator, one input stream and one output, <?= $words ?> instructions, and <a href="assembler.php" target="asm">a front panel with a code playground</a> where programs can be run at full speed or single-stepped.</p>
    <p>The playground is a working interpreter designed to run programs written in GAL. The instruction set is defined in <a href="#inset">section 6</a> below. A set of sample programs is included.</p>
    <p><strong>Is GAL a real assembly language?</strong> Yes, in the same sense that any assembly language is real: it has a documented instruction set, and the assembler on this site translates mnemonics, labels and operands into instructions the machine can execute. What it doesn't do is produce binary code for a commercial processor, because the "CPU" is a software emulator rather than a chip. That puts GAL in a long teaching tradition: the Little Man Computer, Knuth's MIX, and CHIP-8 are all fictional machines people have written genuine assembly for. GAL's design follows the accumulator machines of the 1960s.</p>
    <p>The current version of GAL is <?= GAL_VERSION ?>.</p>

    <h3 id="writing">2. Writing a GAL Program</h3>
    <p>The format of instructions is:</p>
    <p><code>[LABEL:] MNEMONIC [OPERAND]</code></p>
    <p>Labels and mnemonics are not case sensitive, so HLT, hlt and Hlt are all the same thing.</p>
    <p>Except for data (<code>DAT</code>) definitions, LABEL is optional. A label may comprise letters, digits and underscores, but cannot begin with a numeric digit. Every label declaration ends with a colon, including on DAT lines. Cells and labels can be used before they're declared. Note that <code>DAT</code> is a directive rather than an instruction.</p>
    <p>MNEMONIC must be specified – the only exception is that a line may consist of just a label, in which case the label refers to the instruction following.</p>
    <p>There must be at least one space after a label's colon and the mnemonic, and between mnemonic and operand (if there is one).</p>
    <p>Depending on the mnemonic, OPERAND may be optional, and where it is required may be:</p>
    <ul>
      <li>the name of a data cell</li>
      <li>a code label</li>
      <li>an immediate constant.</li>
    </ul>
    <p>An immediate constant must be a whole number (an integer) optionally preceded by a + or - sign. An operand that begins with a digit, a plus sign or a minus sign is treated as an immediate constant and must be a valid whole number; anything else is taken to be the name of a data cell or label.</p>
    <p>For data cells (<code>DAT</code>), a label is required, and it may or may not have an operand. If it has an operand, this sets the cell's initial value and may be:</p>
    <ul>
      <li>an immediate constant</li>
      <li>a string of text between double quote marks (the string may not contain a double quote or a semicolon); each character occupies one cell, followed by an extra cell containing 0 to mark the end</li>
      <li>the name of another data cell, in which case the new cell holds that cell's <em>address</em> rather than its value (a pointer, see <a href="#pointers">Text and Pointers</a>)</li>
    </ul>
    <p>If no initial value is specified, it will be set to zero. For readability, all <code>DAT</code> declarations should be placed together either at the start or end of a program.</p>
    <p>Anything following a semicolon is treated as a comment and is ignored.</p>
    <p>Enter the program with each instruction on a separate line. Whilst it is not necessary, horizontally aligning the mnemonics and the operands helps when reading the program. Blank lines and comments can also aid readability. <a href="#inset">Section 6</a> gives a list of available instructions.</p>

    <h3 id="numbers">3. Numbers</h3>
    <p>The machine considers everything as a number, so letters and symbols are stored as numbers. A table of character codes is given in <a href="#charcod">section 7</a> below. The sample program <a href="assembler.php?pgm=text2numbers.asm" target="asm">text2numbers</a> can also be used to find the code for any particular character(s). Note that the character codes for uppercase letters are different from those for lowercase letters.</p>
    <p>Numbers are whole numbers between <?= number_format(GAL_MIN) ?> and <?= number_format(GAL_MAX) ?>; any calculation that would go outside that range is an error.</p>
    <p>All arithmetic is done in the accumulator. Data can be loaded into the accumulator from a data cell or an immediate constant, read from the input stream, operated upon, stored in a data cell, or printed.</p>
    <p>Printing is the program's responsibility; to move to a new line, use <code>LOD 10</code> followed by <code>PRC</code>, and to print a space, use <code>LOD 32</code> followed by <code>PRC</code>.</p>
    <p>Note that <code>ADD</code> and <code>SUB</code> may use positive or negative constants and this may cause some confusion at first: <code>ADD -4</code> has the same result as <code>SUB 4</code> – both subtract 4 from the value in the accumulator.</p>
    <p>Note that <code>DIV</code> rounds towards zero, and dividing by zero with <code>DIV</code> or <code>MOD</code> is an error.</p>
    <p>It might also be helpful to note that a digit may be read as a character and converted to a number simply by subtracting 48.</p>

    <h3 id="pointers">4. Text and Pointers</h3>
    <p>A <code>DAT</code> string occupies one cell per character, followed by a cell containing 0 which marks the end of the text. <code>MSG: DAT "Hi"</code> creates three cells holding 72, 105 and 0.</p>
    <p>Every data cell has an address: its position in the order the cells were declared, starting from 0. When a <code>DAT</code> operand is the name of another cell, the new cell stores that cell's address, which makes it a pointer. <code>P: DAT MSG</code> makes <code>P</code> hold the address of the first character of <code>MSG</code>.</p>
    <p><code>LDX</code> and <code>STX</code> use a pointer: <code>LDX P</code> loads the accumulator from the cell that <code>P</code> points to, and <code>STX P</code> stores the accumulator there. Because a pointer is just a number, you can add to it to move along the text. Following a pointer to an address outside the declared cells is an error.</p>
    <p>This program prints a string by stepping a pointer along it until it reaches the 0:</p>
    <pre><code>LOOP:  LDX  PTR     ; load the character PTR points at
       JEZ  DONE    ; a 0 marks the end of the text
       PRC          ; print it
       LOD  PTR     ; fetch the address,
       INC          ; move on to the next cell,
       STO  PTR     ; and store it back
       JMP  LOOP
DONE:  HLT

PTR:   DAT  MSG     ; pointer to the text
MSG:   DAT  "Hello" ; the text</code></pre>
    <p><a href="assembler.php?pgm=pointer.asm">Try this out in the playground</a>.</p>

    <h3 id="running">5. Running a Program</h3>
    <p>The playground has an area to enter a program. By default, it loads a simple demo program. You may delete the program (on Windows, click inside the box, press Ctrl+A – Cmd+A on Mac – and then Delete) and type your own program, or you can choose to run one of the sample programs. You could copy and paste a program prepared in, say, Notepad if you wish. The program box is resizable if you want to see more of the program at a time.</p>
    <p>When running a program, if it expects any input, this must be entered in the Input stream before pressing Run (or Ctrl+Enter/Cmd+Enter).</p>
    <p>If you want to see the values held in each data cell when the program stops, click the checkbox labelled 'dump data cells after running'.</p>
    <p>Any output appears in the Output box.</p>
    <p>The panel lights show the lowest bits of each value – 16 bits for the accumulator, 8 for the program counter; the decimal values alongside are always exact. The program counter gives the number of the next instruction to run, counting from 0 and ignoring comments, labels and DAT lines. Error messages, on the other hand, quote the source line, which counts every line including comments and blanks – so the two numbers usually differ.</p>
    <p>A program will terminate when it executes a HLT instruction, or if there are no more instructions. The panel also shows whether or not the program has terminated correctly. If the Halt light is amber it means the program has terminated correctly; if the light is red then it means an error has occurred, and an error message will be displayed.</p>
    <p>If GAL has found an error, this will be shown below the panel. The error message gives the line number of the instruction in error and a clear indication of what is wrong. If the program tries to execute more than <?= number_format(MAX_STEPS) ?> steps it will terminate with a 'runaway program' error.</p>
    <p>After you have run a program, a Step button appears next to Run. Pressing Step (or the F10 key) replays the program one instruction at a time. The panel lights follow each instruction, output appears as it is printed, and the dump of data cells (if you asked for one) updates as cells change. The replay moves forwards only; running the program again starts a fresh replay.</p>
    <p>The 'Copy share link' button beside Run copies a link to your clipboard that contains your program and, if you have entered any, its input. Anyone who opens the link sees them in the program and input boxes, ready to run; the program does not start automatically. The program is held in the part of the link after the # sign, which a browser never sends to the server, so nothing is stored or logged. Very long programs make very long links, and some email programs and messaging apps may cut them short, so for a long program it is safer to share the program text itself. If your browser will not let the page use the clipboard, the link is shown in a box for you to copy by hand.</p>

    <h3 id="inset">6. The Instruction Set</h3>
    <p>The following table is a full list of valid mnemonics:</p>
    <table class="instructions">
      <thead>
        <tr>
          <th scope="col">Mnemonic</th>
          <th scope="col">Operand</th>
          <th scope="col">Description</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($isa as $mnemonic => $spec): ?>
        <tr>
          <td class="mnemonic"><?= e($mnemonic) ?></td>
          <td><?= e(OPERAND_LABELS[$spec['operand']]) ?></td>
          <td><?= e($spec['desc']) ?></td>
        </tr>
      <?php endforeach ?>
        <tr>
          <td class="mnemonic">DAT</td>
          <td><?= e(DAT_OPERAND) ?></td>
          <td><?= e(DAT_DESC) ?></td>
        </tr>
      </tbody>
    </table>
    <p>"cell" means the name of a data cell, "label" a code label, and "constant" an immediate number.</p>

    <h3 id="charcod">7. Character Codes</h3>
    <p>The table below gives a partial list of character codes. Other codes below 32 have no defined meaning and may appear as odd symbols.</p>
    <table>
      <thead>
        <tr>
          <th scope="col" class="codcod">Code</th>
          <th scope="col">Meaning</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>7</td>
          <td>Bell – plays a short beep and flashes the output box (the sound may be blocked until you've clicked something on the page)</td>
        </tr>
        <tr>
          <td>10</td>
          <td>Starts a new line, except directly after a 13 where it is ignored; a 13 followed by a 10 is therefore a single line break</td>
        </tr>
        <tr>
          <td>13</td>
          <td>Starts a new line</td>
        </tr>
        <tr>
          <td>32</td>
          <td>Space</td>
        </tr>
        <tr>
          <td>33-47</td>
          <td>Symbols</td>
        </tr>
        <tr>
          <td>48-57</td>
          <td>Digits 0 - 9</td>
        </tr>
        <tr>
          <td>58-64</td>
          <td>Symbols</td>
        </tr>
        <tr>
          <td>65-90</td>
          <td>Letters A - Z</td>
        </tr>
        <tr>
          <td>91-96</td>
          <td>Symbols</td>
        </tr>
        <tr>
          <td>97-122</td>
          <td>Letters a - z</td>
        </tr>
        <tr>
          <td>123-</td>
          <td>Symbols</td>
        </tr>
      </tbody>
    </table>

    <p><em>Last updated: <?= date('Y-m-d H:i', filemtime(__FILE__)) ?></em></p>
    </div>
  </main>
  <?php include __DIR__ . '/inc/footer.inc.php'; ?>
</div>
</body>
</html>
