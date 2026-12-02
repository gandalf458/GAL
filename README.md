# GAL

**GAL: GAL Assembly Language** is a small assembly-like language of my own design, in the tradition of the Little Man Computer. It has one accumulator, one input stream and one output, and a front-panel playground where programs can be run at full speed or single-stepped one instruction at a time.

**[Try it in your browser](https://www.compassion-in-business.co.uk/learning/assembler.php)**
 · [Introduction](https://www.compassion-in-business.co.uk/learning/learn-gal.php)
 · [User manual](https://www.compassion-in-business.co.uk/learning/gal-manual.php)

![GAL playground example screenshot](images/gal-eg.png)

## Example

```
        LOD FOO    ; load foo into the accumulator
        ADD BAR    ; add the contents of bar
        STO FOOBAR ; store the answer in foobar
        PRN        ; print the answer
        HLT        ; stop

FOO:    DAT 10     ; initialise foo
BAR:    DAT 8      ; initialise bar
FOOBAR: DAT        ; foobar not initialised
```

## Running it

GAL requires PHP 8.0 or later with the `mbstring` extension.

### In a browser

Start PHP's built-in web server from the project folder:

```
php -S localhost:8000
```

then open http://localhost:8000/assembler.php.

Alternatively, copy the files to a suitable web server.

### From the command line

Give the path to a GAL program. From the project folder you can run one of the samples:

```
php assembler.php programs/pointer.asm
```

Add `--memory` to dump the data cells afterwards:

```
php assembler.php programs/pointer.asm --memory
```

To run your own program, use its path, for example `php assembler.php C:\mycode\hello.asm` or `php assembler.php ../hello.asm`. Any file extension works. With no program given, the built-in demo runs.

If a program reads input (`RDN` or `RDC`), the CLI prompts for it at the terminal as it runs.

On Windows, `gal.bat` does the same: edit the path to `php.exe` in it to match your installation, then run `gal programs\pointer.asm`.

## What's in the package

The language itself:

- `gal.inc.php`: the engine (also included by the manual)
- `assembler.php`: the CLI and web playground
- `gal.bat`: Windows launcher for the command-line mode (edit the path to `php.exe`)
- `js/gal.js`, `js/share.js`, `css/gal.css`: the playground's scripts and styles

Documentation and site pages:

- `learn-gal.php`: introduction
- `gal-manual.php`: the manual
- `gal-ex.php`: exercises
- `gal-rn.php`: release notes
- `contact.php`: contact form - change the email addresses for your installation
- `css/styles.css`: styles for every page except the playground
- `inc/`: shared header and footer

Content:

- `programs/`: example GAL programs
- `exercises/`: solutions to the exercises
- `images/`: images

The page headers contain canonical and Open Graph URLs for my own site; change them if you host your own copy.

## Licence

MIT, see [licence](license.txt).
