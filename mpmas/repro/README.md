# Reprodutibilidade (validação do artigo)

Estes scripts reproduzem, com PuLP/CBC, exatamente a álgebra que o gerador PHP
(`service/SmartIrrigationMpmasModel.php`) escreve no `output/modelo.lp`.

- `mirror_param.py` — espelho parametrizável do modelo (catálogo de kits/sensores,
  seleção de modelo, cobertura κ, capacidade cap, σ, β, crédito). A função `solve()`
  reproduz a instância de referência (1 ha) em **R$ 132.249,98** e permite trocar
  área/talhões, teto de crédito e coeficientes.
- `m2_run.py` — sensibilidade a β, σ e preço, e a curva fina do teto de crédito
  (Tabelas 2–3 do artigo).
- `figuras.py` — gera `fig_credito.pdf` (Figura 2 do artigo).

Requer: `pip install pulp` (CBC acompanha o PuLP).
Uso: `python3 m2_run.py` / `python3 figuras.py`.
