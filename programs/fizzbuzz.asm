; fizzbuzz - count from 1 to 50 replacing any number that is divisible by 3 with the
; word Fizz, any number that is divisible by 5 with the word Buzz, and any number
; divisible by both 3 and 5 with FizzBuzz; print each word or number on a new line

LOOP:     LOD N           ; N = N + 1
          INC
          STO N
          SUB LIMIT
          JGZ DONE        ; stop once N > 100

          CLR
          STO FLAG        ; FLAG = 1 if Fizz or Buzz gets printed

          LOD N
          MOD 3           ; modulo divide by 3
          JNZ NOFIZZ
          LOD 70          ; F
          PRC
          LOD 105         ; i
          PRC
          LOD 122         ; z
          PRC
          LOD 122         ; z
          PRC
          LOD 1
          STO FLAG

NOFIZZ:   LOD N
          MOD 5           ; modulo divide by 5
          JNZ NOBUZZ
          LOD 66          ; B
          PRC
          LOD 117         ; u
          PRC
          LOD 122         ; z
          PRC
          LOD 122         ; z
          PRC
          LOD 1
          STO FLAG

NOBUZZ:   LOD FLAG
          JNZ NEWLINE     ; a word was printed, so skip the number
          LOD N
          PRN

NEWLINE:  LOD 10         ; new line character
          PRC
          JMP LOOP

DONE:     HLT

N:        DAT 0
LIMIT:    DAT 50
FLAG:     DAT 0
