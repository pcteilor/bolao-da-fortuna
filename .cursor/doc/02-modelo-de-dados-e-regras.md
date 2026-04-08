# Modelo de Dados e Regras de Negocio

## Regra de ouro

Tudo que impacta dinheiro, conferencia, estrategia ou premiacao precisa estar salvo no banco.

## Entidades principais

### Bolao

Campos esperados:

- nome
- orcamento_total
- valor_cota
- concurso_alvo
- status

Status sugeridos:

- planejamento
- ativo
- finalizado

### Participacao

Campos esperados:

- user_id
- bolao_id
- cotas

### Jogo

Campos esperados:

- bolao_id
- numeros
- tipo
- custo
- hash_unico

Regras:

- dezenas de 1 a 60
- sem repeticao
- sempre ordenadas
- hash deterministico para evitar duplicidade

### Concurso

Campos esperados:

- numero
- data
- dezenas
- acumulado
- json_raw

Regras:

- nunca duplicar concurso
- sempre validar 6 dezenas no resultado oficial
- guardar o JSON bruto para auditoria

### Resultado

Campos esperados:

- jogo_id
- acertos
- faixa
- premio

Faixas:

- 4 acertos: quadra
- 5 acertos: quina
- 6 acertos: sena

## Formula de premiacao

Regra definida:

`premio_usuario = premio_total * (cotas_usuario / total_cotas)`

## Regras da engine de estrategia

Entrada principal:

- orcamento_total

Processo esperado:

1. gerar combinacoes de distribuicao por tipo de jogo
2. filtrar por custo total dentro do orcamento
3. calcular expansao em combinacoes equivalentes
4. aplicar penalidade para sobreposicao e concentracao ruim
5. retornar a melhor estrategia com justificativa

## Regras da geracao de jogos

Obrigatorio:

- ordenar numeros
- manter unicidade por hash
- evitar repeticao excessiva entre jogos

Heuristicas desejadas:

- equilibrar pares e impares
- distribuir entre faixas 1-20, 21-40 e 41-60
- evitar sequencias obvias

## Regras de conferencia

Para cada jogo:

1. comparar com as dezenas do concurso salvo localmente
2. contar intersecao
3. classificar a faixa
4. salvar o resultado persistido

