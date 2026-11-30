; Exercise 3 (GAL 1.1+)
; Hello world - print the message Hello, world!

LOOP:   LDX P       ; get the character at the address held in P
        JEZ DONE    ; if it's zero, we're done
        PRC         ; else, print it
        LOD P       ; increment the pointer P
        INC
        STO P
        JMP LOOP

DONE:   HLT

TEXT:   DAT "Hello, world!"   ; the string
P:      DAT TEXT              ; the pointer: holds the address of TEXT
