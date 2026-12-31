# Capacidades

A fonte é `ProviderRegistry::describe()`, servida em `GET /api/v1/social-providers`. Na Bluesky, a publicação de texto foi validada com conta real em 2026-12-30; imagens, carrossel e agendamento aparecem como "supported" por estarem implementados, mas ainda não foram validados.

| Bluesky | Limite |
|---------|--------|
| Texto | 300 grafemas e 3000 bytes |
| Imagens | 4 por post, 2 MB cada |
| Métricas | seguidores, curtidas, respostas, reposts, citações, salvamentos |
| Sem informação | alcance, impressões, visualizações, cliques |

Demais redes: ainda não avaliadas.
