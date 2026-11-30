; Exercise 6 (GAL 1.1+)
; Calculate and print the first N Fibonacci numbers
; will print the first 2 numbers even if N is zero or negative

        RDN       ; read N
        STO N     ; save it
        LOD F1    ; 1st fibby
        PRN       ; print it
        LOD 32    ; space character
        PRC       ; print space

        LOD F2    ; 2nd fibby
        PRN       ; print it
        LOD 32
        PRC       ; print a space

        LOD N
        SUB 2
        STO N     ; N = N - 2
        JLZ DONE
        JEZ DONE

LOOP:   LOD F2    ; get the last number
        ADD F1    ; add the previous number
        PRN       ; print the result
        SWP F2    ; F2 = new, acc = old F2
        SWP F1    ; F1 = old F2, acc = old F1
        LOD 32
        PRC       ; print a space
        LOD N
        DEC
        STO N     ; N = N - 1
        JEZ DONE
        JMP LOOP

DONE:   HLT

F1:     DAT 0   ; last-but-1 fibby
F2:     DAT 1   ; last fibby
TMP:    DAT     ; temporary storage
N:      DAT
