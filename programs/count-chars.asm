; count-chars - read a string of characters and count the number of
; characters, including white space, and print the result

        CLR          ; or LOD +0
        STO COUNT
LOOP:   RDC          ; next character code into the accumulator
        JEZ DONE     ; code 0 means end of input
        LOD COUNT
        INC
        STO COUNT
        JMP LOOP

DONE:   LOD COUNT
        PRN
        HLT

COUNT:  DAT
