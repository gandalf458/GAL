; Exercise 12
; read a number one character at a time, check that it is a numeric digit
; if it is numeric convert it to a number and print it out
; if a character is not numeric, print a message

LOOP:   RDC
        JEZ DONE      ; no more characters
        SUB 48
        JLZ NOTN      ; check it's a numeric digit
        SUB 9
        JGZ NOTN
        ADD 9

        STO A
        LOD V
        MUL 10
        ADD A
        STO V
        JMP LOOP

NOTN:   LDX P         ; print not a number message
        JEZ END
        PRC
        LOD P
        INC
        STO P
        JMP NOTN

END:    HLT

DONE:   LOD V
        PRN
        HLT

A:      DAT           ; number read in
V:      DAT 0         ; running total
P:      DAT MSG       ; pointer to message
MSG:    DAT "Not a number"
