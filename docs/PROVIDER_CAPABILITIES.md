# Capacidades

A fonte é `ProviderRegistry::describe()`, servida em `GET /api/v1/social-providers`. Texto, imagens, carrossel e agendamento da Bluesky aparecem como "supported" por estarem implementados, mas **ainda não foram validados com conta real**.

| Bluesky | Limite |
|---------|--------|
| Texto | 300 grafemas e 3000 bytes |
| Imagens | 4 por post, 2 MB cada |
| Métricas | seguidores, curtidas, respostas, reposts, citações, salvamentos |
| Sem informação | alcance, impressões, visualizações, cliques |

Demais redes: ainda não avaliadas.
