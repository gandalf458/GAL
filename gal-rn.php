<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>GAL Assembly Language Release Notes</title>
<link rel="stylesheet" href="css/styles.css?v=1">
<meta name="description" content="Release notes for GAL Assembly Language: version releases and non-release updates, newest first">
<link rel="canonical" href="https://www.compassion-in-business.co.uk/learning/gal-rn.php">
<meta property="og:title" content="GAL Assembly Language Release Notes">
<meta property="og:description" content="Release notes for GAL Assembly Language: version releases and non-release updates, newest first">
<meta property="og:type" content="website">
<meta property="og:url" content="https://www.compassion-in-business.co.uk/learning/gal-rn.php">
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
  <?php include 'inc/header.inc.php'; ?>
  <main class="log">
    <h1>GAL: GAL Assembly Language</h1>
    <h2>Release Notes</h2>

    <h3>Website update : 2026-12-02</h3>
    <p>The source code for GAL is now available on <a href="https://github.com/gandalf458/GAL">GitHub</a>.</p>

    <h3>Release 1.1 : 2026-11-25</h3>
    <p>Release 1.1 introduces indirect addressing. Whereas <code>LOD P</code> loads the value in cell P, the new <code>LDX P</code> and <code>STX P</code> instructions treat the value in P as an address, and load from or store to the cell it points to.</p>
    <p>To support this, <code>DAT</code> has two new forms: <code>DAT "text"</code> stores a string, one character per cell, followed by a terminating 0, and <code>DAT [label]</code> stores the address of a label, creating a pointer.</p>
    <p>For example:</p>
    <pre><code>LOOP: LDX P              ; load the character at the address in P
      JEZ DONE           ; stop at the terminating 0
      PRC                ; print the character
      LOD P              ; advance the pointer
      INC
      STO P
      JMP LOOP           ; repeat
DONE: HLT
TEXT: DAT "Hello, world" ; the string: one character / cell, trailing 0
P:    DAT TEXT           ; the pointer: holds the ADDRESS of TEXT</code></pre>
    <p>A new instruction, swap (SWP) has been added which swaps the contents of a data cell and the accumulator.</p>
    <p>The engine has been limited to 32 bits, so it will handle numbers between -2,147,483,648 and 2,147,483,647.</p>
    <p>Also, the manual has been substantially updated, and a few more exercises added.</p>
    <p>Note: All GAL 1.0 programs will still run with GAL 1.1. These additions simply make some tasks easier – witness the Hello World example above.</p>

    <h3>Website update : 2026-11-16</h3>
    <p>Programs can now be replayed one instruction at a time. After running, press Step (or F10), and the panel lights, output and data cells follow each instruction as it executes.</p>
    <p>Run can now be invoked by pressing Ctrl+Enter (Cmd+Enter on a Mac).</p>
    <p>A new Share option has been added; you can share a program you have written.</p>
    <p>Sample programs can now be run directly from the playground.</p>

    <h3>Website update : 2026-11-09</h3>
    <p>The main changes are to the playground page, including:</p>
    <ul>
      <li>Tooltips have been repositioned as they were partly hidden on some devices.</li>
      <li>The Run button is disabled once pressed, so the program cannot be run twice.</li>
      <li>A program containing no instructions now shows an error instead of reporting (nothing was printed).</li>
      <li>A copyright notice and MIT license have been added.</li>
      <li>The playground now displays correctly on mobile devices.</li>
    </ul>

    <h3>Website update : 2026-11-02</h3>
    <p>Tool tips have been added to some fields on the playground page. Some updates have been made to the manual, and some improvements made to the code: in particular clearer error messages and character limits for the program and inputs (20,000 chars and 5,000 chars respectively).</p>

    <h3>Website update : 2026-10-26</h3>
    <p>The sequence of instructions in the manual and on the assembler page have been changed to be more logical, and a set of exercises has been added.</p>

    <h3>Release 1.0 : 2026-10-19</h3>
    <p>GAL: GAL Assembly Language released. An assembler with 22 instructions and playground, a library of sample programs, and a user manual.</p>

  </main>
  <?php include 'inc/footer.inc.php'; ?>
</div>
</body>
</html>
