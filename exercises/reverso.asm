; Exercise 8
; take a string, reverse the order of the characters, and print the result

FIND:   LDX HI          ; find the end of the string
        JEZ GOT         ; stop at the terminating 0
        LOD HI          ; increment HI
        INC
        STO HI
        JMP FIND

GOT:    LOD HI          ; WP -> one past the last char
        STO WP
        DEC             ; HI -> the last char
        STO HI

LOOP:   LOD HI          ; keep swapping while HI > LO
        SUB LO
        JGZ SWAP
        JMP NEXT

SWAP:   LDX LO          ; TMP = *LO
        STO TMP
        LDX HI          ; *LO = *HI
        STX LO
        LOD TMP         ; *HI = TMP
        STX HI
        LOD LO          ; increment LO
        INC
        STO LO
        LOD HI          ; decrement HI
        DEC
        STO HI
        JMP LOOP

NEXT:   LOD P           ; print the result
        SUB WP
        JEZ DONE
        LDX P
        PRC
        LOD P           ; increment P
        INC
        STO P
        JMP NEXT

DONE:   HLT

WP:     DAT
LO:     DAT BUF
HI:     DAT BUF
P:      DAT BUF
TMP:    DAT
BUF:    DAT "Hello"
