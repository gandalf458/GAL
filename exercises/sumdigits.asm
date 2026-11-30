; Exercise 7
; Read a number and sum the digits

LOOP:   RDC         ; read a character
        JEZ DONE    ; no more characters
        STO TEMP    ; save it

        ; check it's a number - ignore if not
        SUB 48      ; check if < 48
        JLZ LOOP    ; it is
        SUB 9       ; check if > 57
        JGZ LOOP    ; it is

        LOD TEMP    ; retrieve the input character 
        SUB 48      ; convert to a number
        ADD TOTAL   ; add to the total
        STO TOTAL
        JMP LOOP

DONE:   LOD TOTAL   ; reload total
        PRN         ; and print it
        HLT

TEMP:   DAT         ; temporary cell
TOTAL:  DAT 0       ; initialise total
