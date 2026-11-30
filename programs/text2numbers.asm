; text2numbers - read a string of characters and print their number

LOOP:   RDC           ; read a character
        JEZ DONE
        PRN           ; print the character's number
        LOD 32
        PRC           ; print a space
        JMP LOOP

DONE:   HLT
