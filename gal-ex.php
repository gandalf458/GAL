<!DOCTYPE html>
<html lang="en-GB">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Exercises for Learning Assembly Language Programming with GAL</title>
<link rel="stylesheet" href="css/styles.css?v=1">
<meta name="description" content="Exercises for learning assembly language with GAL: one accumulator, 20+ instructions, a browser interpreter and sample programs">
<link rel="canonical" href="https://www.compassion-in-business.co.uk/learning/gal-ex.php">
<meta property="og:title" content="Exercises for Learning Assembly Language Programming with GAL">
<meta property="og:description" content="Learn assembly language by doing: GAL exercises with worked solutions you can run in the browser, from your first loop to Fibonacci numbers.">
<meta property="og:type" content="website">
<meta property="og:url" content="https://www.compassion-in-business.co.uk/learning/gal-ex.php">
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
  <main class="two-col two-col--equal">
    <div class="intro">
      <h1>GAL: GAL Assembly Language</h1>
      <h2>Exercises</h2>
      <p>To get some experience at writing assembly language programs, try coding some of the following exercises. Try your hand before looking at the code provided.</p>
      <p>It is assumed that you have read the manual, and have toyed with at least some of the sample programs.</p>
      <p>Remember if you need to determine the number for a letter or symbol, you can use <a href="assembler.php?pgm=text2numbers.asm" target="_blank">text2numbers</a> (opens in a new tab).</p>
      <p>The exercises are listed in no particular order, and are not necessarily in order of complexity.</p>
      <p>The solutions given are only one way to solve the problem. If your program produces the correct result then it is just as good – and it might even be better!</p>
      <p>Some exercises offer two solutions; the first is a solution using GAL 1.0 (prior to LDX/STX/SWP instructions), the second is for GAL 1.1 and above. There is something to be said for simplicity as the earlier versions often execute fewer steps.</p>
    </div>

    <div class="sections">
      <section>
        <h3>1. Sum a set of numbers</h3>
        <p>Write a program to read a series of numbers and print the total.</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=sumnumbers.asm" target="asm">Display and run</a> (opens in a new tab)</p>
        </details>
      </section>

      <section>
        <h3>2. Largest of 3 numbers</h3>
        <p>Write a program to read three numbers and print the largest.</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=largest3.asm" target="asm">Display and run</a> (opens in a new tab)</p>
        </details>
      </section>

      <section>
        <h3>3. Hello world</h3>
        <p>Write a program to print the message Hello, world!</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=hello.asm" target="asm">Display and run (v1)</a> (opens in a new tab)</p>
          <p><a href="assembler.php?ex=hello2.asm" target="asm">Display and run (v2)</a> (opens in a new tab)</p>
        </details>
      </section>

      <section>
        <h3>4. Check if a character is numeric</h3>
        <p>Write a program to read a character and test whether or not it is numeric. Print Y if it is, or N if not.</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=checknum.asm" target="asm">Display and run</a> (opens in a new tab)</p>
        </details>
      </section>

      <section>
        <h3>5. Odd or even</h3>
        <p>Write a program to read a number and print whether it is odd or even.</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=oddeven.asm" target="asm">Display and run (v1)</a> (opens in a new tab)</p>
          <p><a href="assembler.php?ex=oddeven2.asm" target="asm">Display and run (v2)</a> (opens in a new tab)</p>
        </details>
      </section>

      <section>
        <h3>6. Fibonacci numbers</h3>
        <p>Write a program to read a number N, and calculate and print the first N numbers in the Fibonacci sequence. The first two Fibonacci numbers are 0 and 1; after that the next number is obtained by taking the last two numbers and adding them together.</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=fibonacci.asm" target="asm">Display and run (v1)</a> (opens in a new tab)</p>
          <p><a href="assembler.php?ex=fibonacci2.asm" target="asm">Display and run (v2)</a> (opens in a new tab)</p>
        </details>
      </section>

      <section>
        <h3>7. Sum the digits</h3>
        <p>Write a program to read a number and sum all its digits. Print the result. Hint: there is a trick to this one, and you will most likely need modified code from exercise 4.</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=sumdigits.asm" target="asm">Display and run</a> (opens in a new tab)</p>
        </details>
      </section>

      <section>
        <h3>8. Reverse a string</h3>
        <p>Write a program to reverse the characters of a string and print the result.</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=reverso.asm" target="asm">Display and run</a> (opens in a new tab)</p>
        </details>
      </section>

      <section>
        <h3>9. Convert to uppercase</h3>
        <p>Write a program to convert a string to uppercase; if the characters are not lowercase leave them untouched. Overwrite lowercase letters with the corresponding uppercase letter.</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=lc2uc.asm" target="asm">Display and run</a> (opens in a new tab)</p>
        </details>
      </section>

      <section>
        <h3>10. Read and swap two numbers</h3>
        <p>Write a program to read two numbers, swap them and print them out in the opposite order. A simple exercise in using the SWP instruction.</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=swapnum.asm" target="asm">Display and run</a> (opens in a new tab)</p>
        </details>
      </section>

      <section>
        <h3>11. Factorial</h3>
        <p>Write a program to read a number (from 1 to 12) and calculate and print the factorial of that number.</p>
        <details>
          <summary>Show me the code</summary>
          <p><a href="assembler.php?ex=factorial.asm" target="asm">Display and run</a> (opens in a new tab)</p>
        </details>
      </section>
    </div>
  </main>
  <?php include 'inc/footer.inc.php'; ?>
</div>
</body>
</html>
