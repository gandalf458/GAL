; Exercise 2
; Find the largest of 3 entered numbers
; (no need to terminate the input with zero as it only expects 3 numbers)

          RDN       ; read 1st number
          STO A
          RDN       ; read 2nd number
          STO B
          SUB A
          JLZ M1
          LOD B     ; B is bigger
          STO A     ; store in A
M1:       RDN       ; read 3rd number
          STO B
          SUB A
          JLZ M2
          LOD B     ; B is bigger
          STO A     ; store in A
M2:       LOD A     ; need to reload A if A was bigger
          PRN
          HLT

A:        DAT       ; will hold the largest number
B:        DAT
