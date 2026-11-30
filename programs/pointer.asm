; pointer - take a string of text and print it out

LOOP:   LDX PTR     ; load the character PTR points at
        JEZ DONE    ; a 0 marks the end of the text
        PRC         ; print it
        LOD PTR     ; fetch the address,
        INC         ; move on to the next cell,
        STO PTR     ; and store it back
        JMP LOOP
DONE:   HLT

PTR:    DAT MSG
MSG:    DAT "Hello"
