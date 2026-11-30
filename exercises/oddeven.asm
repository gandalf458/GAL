; Exercise 5
; Read a number and print whether it's odd or even

          RDN       ; read a number
          MOD 2     ; modulo divide by 2
          JEZ EVEN
          LOD 79    ; O
          PRC
          LOD 100   ; d
          PRC
          PRC
          HLT

EVEN:     LOD 69    ; E
          PRC
          LOD 118   ; v
          PRC
          LOD 101   ; e
          PRC
          LOD 110   ; n
          PRC
          HLT
