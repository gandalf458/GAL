; echo-string - read a string of characters and print it out

LOOP:   RDC           ; read a character
        JEZ DONE
        PRC           ; print it
        JMP LOOP

DONE:   HLT
