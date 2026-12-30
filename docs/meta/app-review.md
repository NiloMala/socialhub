# Análise do app na Meta (App Review)

Enviar somente depois que a verificação da empresa for aprovada. Os textos em inglês vão no formulário da Meta, um por permissão.

## Facebook e Instagram (configuração `SocialHub`)

### pages_show_list

```text
SocialHub is a web tool where businesses plan and publish social media content. After the user logs in with Facebook, we use pages_show_list to list the Facebook Pages they manage, so those Pages (and the Instagram professional accounts linked to them) appear as connected accounts in SocialHub. The user then chooses which account receives each post.
```

### pages_read_engagement

```text
We use pages_read_engagement to read the connected Page's name, picture and linked Instagram account, and, for posts published through SocialHub, the permalink and the number of reactions, comments and shares, plus the Page follower count. These numbers are shown only to the organization that connected the Page, in the SocialHub analytics screen.
```

### pages_manage_posts

```text
We use pages_manage_posts to publish to the user's Facebook Page the content the user wrote in SocialHub: text, photos, videos and stories. Publishing happens only when the user clicks "publish" or schedules the post, or when an automation that the user connected and authorized does it on their behalf.
```

### instagram_basic

```text
We use instagram_basic to show the Instagram professional account linked to the user's Page (username, name and profile picture) as a connected account, and to read the permalink, like count, comment count and follower count for posts published through SocialHub.
```

### instagram_content_publish

```text
We use instagram_content_publish to publish to the user's Instagram professional account the images, videos, Reels and stories that the user uploaded to SocialHub, immediately or at the date and time the user scheduled.
```

### business_management

```text
Many of our users manage their Pages through a Meta business portfolio. We use business_management only so that those Pages and their linked Instagram accounts are returned when the user connects, and can be selected in SocialHub. We do not create, edit or delete business assets, and we do not manage ads.
```

## Threads

### threads_basic

```text
We use threads_basic to identify the Threads account the user connects (username, name and profile picture) and to show it in SocialHub as a connected account.
```

### threads_content_publish

```text
We use threads_content_publish to publish to the user's Threads profile the text, images and videos the user wrote and uploaded in SocialHub, immediately or at the date and time the user scheduled.
```

### threads_manage_insights

```text
We use threads_manage_insights to show the user the likes, replies, reposts and quotes of posts published through SocialHub and the follower count of the connected account, in the SocialHub analytics screen.
```

## Instruções para o avaliador (campo de acesso de teste)

```text
1. Open https://socialhub.teatende.online and click "Criar conta" (Create account). Sign up with any email; no payment or card is required.
2. In the menu, open "Contas sociais" (Social accounts), click "Conectar conta" (Connect account), choose Facebook, Instagram or Threads and complete the Meta login.
3. Open "Publicações" (Posts), click "Nova publicação" (New post), write a text, add an image, select the connected account, click "Salvar rascunho" (Save draft) and then "Publicar agora" (Publish now).
4. The published post link appears on the right side of the screen.
To disconnect: "Contas sociais", open the account and click the disconnect button. The stored access token is deleted.
```

## Endereços pedidos no formulário

- Política de privacidade: `https://socialhub.teatende.online/privacidade`
- Exclusão de dados (instruções): `https://socialhub.teatende.online/privacidade#exclusao`
- Termos: `https://socialhub.teatende.online/termos`

## Roteiro do vídeo

Grave o computador com a barra de endereço visível. Use a sua conta, numa organização sem dados que você não queira mostrar.

1. Abra o site e entre.
2. **Contas sociais → Conectar conta → Facebook.** Mostre a tela da Meta: a escolha da Página, do Instagram e a lista de permissões.
3. Mostre as contas conectadas, com nome e foto.
4. Crie um post com uma imagem, marque a Página e o Instagram e publique.
5. Abra o link e mostre o post no Facebook e no Instagram.
6. Abra **Analytics** e mostre os números do post e os seguidores.
7. Repita os passos 2 a 5 com o **Threads**.
8. Desconecte uma conta.

Antes de gravar, remova o acesso do SocialHub em https://www.facebook.com/settings?tab=business_tools, para a tela de permissões aparecer completa.
