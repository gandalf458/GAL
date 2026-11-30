; Exercise 4
; Read a single character and check if it's a numeric character,
; print Y if it is, or N if not
; (numeric characters are in the range 48 to 57,
;  Y is 89 and N is 78 - code 47 is / and code 58 is : )

        RDC         ; read a character
        SUB 48      ; check if < 48
        JLZ NOTN    ; it is

        SUB 9       ; check if > 57
        JGZ NOTN    ; it is

        LOD 89      ; Y
        PRC
        HLT

NOTN:   LOD 78      ; N
        PRC
        HLT
