; echo - read a number and print it, then read the rest of the input and
; print it (discarding the single separator space RDN leaves behind)

        RDN         ; read a number
        PRN         ; print it
        LOD 32
        PRC         ; print a space between the number and the text

FIRST:  RDC         ; the character RDN left behind
        JEZ DONE    ; nothing follows the number at all
        SUB 32      ; is it the separator space?
        JEZ LOOP    ; yes - discard it and join the echo loop
        ADD 32      ; no - restore it and print it
        PRC
LOOP:   RDC         ; read a character
        JEZ DONE    ; all done?
        PRC         ; print it
        JMP LOOP

DONE:   HLT
