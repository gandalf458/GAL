; Exercise 11
; write a program to read a number from 0 to 12 and print its factorial
; (over 12 the machine stops with an overflow error)
; if the number is negative, print '?' as no factorial exists

        RDN
        JLZ BAD       ; no factorial of a negative number
        JEZ ONE       ; 0! = 1
        STO N
        STO M         ; N holds the product, M counts down
LOOP:   SUB 3         ; the accumulator holds M here
        JLZ DONE      ; M has reached 2: everything is multiplied
        LOD M
        DEC
        MUL N         ; acc = (M - 1) x N
        STO N
        LOD M
        DEC
        STO M         ; M = M - 1, and the accumulator holds it again
        JGZ LOOP      ; still counting down

DONE:   LOD N
        PRN
        HLT

ONE:    LOD 1         ; the special case: 0! is 1 by definition
        PRN
        HLT

BAD:    LOD 63        ; '?'
        PRC
        HLT

N:      DAT
M:      DAT
