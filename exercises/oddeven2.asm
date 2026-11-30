; Exercise 5 (GAL 1.1+)
; Read a number and print whether it's odd or even

          RDN       ; read a number
          MOD 2     ; modulo divide by 2
          JEZ EVEN
ODD:      LDX PO
          JEZ DONE
          PRC
          LOD PO    ; increment the pointer
          INC
          STO PO
          JMP ODD

EVEN:     LDX PE
          JEZ DONE
          PRC
          LOD PE    ; increment the pointer
          INC
          STO PE
          JMP EVEN

DONE:     HLT

TXTO:     DAT "Odd"
PO:       DAT TXTO
TXTE:     DAT "Even"
PE:       DAT TXTE
