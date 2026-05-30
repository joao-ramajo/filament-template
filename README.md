# Admin Template

Template administrativo genérico construído com Laravel e Filament.

Este repositório serve como base para novos painéis internos, backoffices e sistemas administrativos. A ideia é começar com uma estrutura pronta para autenticação, CRUDs, dashboard, assets e deploy com Docker, e depois adaptar os nomes, domínios e regras de negócio para o projeto final.

## Objetivo

O projeto foi mantido propositalmente genérico para facilitar a reutilização.

Você pode usar esta base para:

- iniciar uma nova plataforma administrativa;
- validar rapidamente um MVP interno;
- estruturar recursos e entidades no Filament;
- reaproveitar setup local e deploy com Docker;
- substituir placeholders por nomes definitivos do produto.

## O que já vem preparado

- Aplicação Laravel com painel Filament
- Estrutura para recursos administrativos
- Build frontend com Vite
- Ambiente local com Composer e npm
- Setup Docker para deploy/produção
- Documentação inicial de execução e deploy

## O que deve ser customizado em um novo projeto

- Nome da aplicação
- Domínio e variáveis de ambiente
- Nomes de containers e diretórios de deploy
- Entidades, regras de negócio e permissões
- Textos de interface e documentação

## Convenção de placeholders

Para facilitar a busca e substituição, este template usa placeholders genéricos como:

- `Admin Template`
- `admin-template`
- `template_admin`

Ao transformar esta base em um produto real, procure por esses valores e substitua pelos nomes definitivos do projeto.
