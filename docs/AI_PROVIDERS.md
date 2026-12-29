# Provedores de IA

## Textos: Claude (Anthropic)

- SDK oficial `anthropic-ai/sdk`; código em `app/Modules/Ai/`. A interface `TextGenerator` isola o provedor.
- Modelo padrão `claude-opus-5-6` (`AI_TEXT_MODEL`), esforço `medium`, saída estruturada em JSON.
- Recusas: a API tenta um modelo alternativo (`fallbacks: default`).
- Este modelo exige retenção de dados de 30 dias na conta Anthropic.
- Cada geração registra tokens e custo estimado (`ai_generations.cost_usd_micros`; preços em `config/ai.php`).
- Configuração: `ANTHROPIC_API_KEY` no `.env` do servidor.

**Situação:** testado com respostas simuladas. Nenhuma chamada real foi feita.

## Imagem e vídeo

Não implementados.
