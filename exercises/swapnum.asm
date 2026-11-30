; Exercise 10
; read two numbers, swap them and print them out in the opposite order

        RDN         ; read a number
        STO A       ; store it
        RDN         ; read a number
        STO B       ; store it

        SWP A
        SWP B
        STO A

        PRN         ; print A
        LOD 32
        PRC         ; print a space
        LOD B
        PRN         ; print B
        HLT

A:      DAT
B:      DAT
