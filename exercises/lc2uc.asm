; Exercise 9
; take a string of lowercase letters and convert them to uppercase

                        ; lowercase letters are in the range 97-122
                        ; uppercase letters are in the range 65-90
                        ; so to covert to uppercase subtract 32
LOOP:   LDX P
        JEZ DONE        ; all done?
        SUB 97
        JLZ NOTLC1
        SUB 25
        JGZ NOTLC2
        ADD 90          ; convert to uppercase (-97 - 25 + 90 = -32)
PRT:    PRC             ; print the character
        STX P           ; replace the converted letter
        LOD P           ; increment the pointer
        INC
        STO P
        JMP LOOP

NOTLC1: ADD 97          ; not lowercase, restore value
        JMP PRT

NOTLC2: ADD 122         ; not lowercase, restore value
        JMP PRT

DONE:   HLT

TXT:    DAT "hello AZaz@[`{"    ; include boundary cases
P:      DAT TXT
