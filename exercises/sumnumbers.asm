; Exercise 1
; Read a series of numbers and total them
; (zero terminates the sequence)

LOOP:     RDN         ; read a number
          JEZ DONE    ; if zero, we're done
          ADD TOTAL   ; add total to the accumulator
          STO TOTAL   ; store back in total
          JMP LOOP

DONE:     LOD TOTAL
          PRN         ; print the total
          HLT

TOTAL:    DAT
