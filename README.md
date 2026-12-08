# Sistema de Avaliação de Trabalhos Acadêmicos em Simpósios

Aplicação Laravel para administrar simpósios, critérios, trabalhos, distribuição de avaliadores e avaliações presenciais via QR Code.

## Ambiente local

O projeto usa o container Docker `simposio-ufopa-app` com PHP 8.4. Após iniciar o ambiente:

```bash
docker exec simposio-ufopa-app php artisan migrate --seed
docker exec simposio-ufopa-app npm run build
```

Em `APP_ENV=local`, o seed cria contas de demonstração e três simpósios de exemplo. Execute `php artisan db:seed` novamente para atualizar o cenário sem duplicar seus registros.

Credenciais locais:

| Perfil | E-mail | Senha |
| --- | --- | --- |
| Administrador | `admin@simposio.local` | `password` |
| Avaliador inicial | `avaliador@simposio.local` | `password` |
| Avaliadores de demonstração | `avaliador.demo01@simposio.local` a `avaliador.demo04@simposio.local` | `password` |
| Avaliador de demonstração inativo | `avaliador.demo05@simposio.local` | `password` |

Não use essas credenciais em produção. O seeder demonstrativo não roda fora do ambiente `local`.

## QR Codes em rede local

Configure `APP_URL` com o endereço HTTPS que os celulares dos avaliadores conseguem acessar, por exemplo `https://simposio.exemplo.edu.br` ou o hostname/IP HTTPS disponibilizado na rede do evento. Gere ou imprima os QR Codes somente depois de conferir esse valor, pois ele determina o domínio absoluto codificado nos cartões. Não use `localhost` quando os celulares acessarem por outro dispositivo.

## Verificações

```bash
docker exec simposio-ufopa-app php artisan test
docker exec simposio-ufopa-app ./vendor/bin/pint --test
docker exec simposio-ufopa-app npm run build
```

Consulte `AGENTS.md` para a arquitetura, regras de negócio e comandos de manutenção do projeto.
