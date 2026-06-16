# TeamBalancer

Sistema web desenvolvido em **PHP 8.3 + Laravel 12** para gerenciar colaboradores, regras de incompatibilidade e executar a distribuição inteligente de equipes em boxes de trabalho. O projeto foi construído com foco em painel administrativo, regras de negócio, histórico auditável, permissões por perfil e automação de decisões operacionais.

## Visão geral

O TeamBalancer resolve um problema comum em operações com equipes: distribuir colaboradores entre boxes respeitando capacidade, produtividade, incompatibilidades cadastradas e rotatividade histórica. A aplicação permite que um usuário administrativo cadastre os colaboradores, configure os parâmetros da distribuição, execute alocações manuais ou automáticas e acompanhe o resultado por meio de histórico, métricas e dashboard.

A base foi organizada para manter regras de negócio fora da camada de interface, registrar execuções de forma auditável e permitir evolução do algoritmo de distribuição sem comprometer o restante da aplicação.

## Principais recursos

- Painel administrativo com **Filament 4**.
- Cadastro de colaboradores com nível de produtividade e observações.
- Cadastro de incompatibilidades entre colaboradores com validações customizadas.
- Execução de distribuição manual ou automática de equipes.
- Algoritmo de balanceamento considerando produtividade, capacidade dos boxes, restrições e histórico.
- Suporte opcional a solver **GLPK** para otimização matemática, com fallback em PHP.
- Histórico de execuções com status, tentativas, métricas, telemetria e atribuições por box.
- Dashboard analítico para acompanhamento das distribuições.
- Controle de acesso com roles e permissions usando **Filament Shield / Spatie Permission**.
- Autenticação tradicional e integração com **Google OAuth** via Laravel Socialite.
- Job assíncrono para geração opcional de justificativa da distribuição com IA.
- Testes automatizados cobrindo domínio, serviços, resources do Filament, regras e parser GLPK.

## Stack técnica

| Camada | Tecnologias |
| --- | --- |
| Backend | PHP 8.3, Laravel 12 |
| Admin/UI | Filament 4, Blade, Livewire |
| Frontend build | Vite 7, Tailwind CSS 4 |
| Banco de dados | MySQL/MariaDB ou outro banco suportado pelo Laravel |
| Autorização | Spatie Laravel Permission, Filament Shield |
| Autenticação social | Laravel Socialite / Google OAuth |
| Filas | Laravel Queue com driver database |
| IA opcional | OpenAI Responses API |
| Otimização opcional | GLPK (`glpsol`) |
| Testes | PHPUnit 11 |

## Arquitetura e decisões técnicas

O projeto separa a lógica de negócio em serviços e objetos de dados para evitar regras complexas dentro dos controllers ou resources do Filament.

Componentes relevantes:

- `BoxDistributionService`: orquestra a execução da distribuição, valida pré-condições, calcula scores, aplica fallback e persiste o histórico em transação.
- `DistributionAnalyticsService`: consolida dados para o dashboard analítico.
- `DistributionJustificationAiService`: integra com a API da OpenAI para gerar uma leitura operacional do resultado.
- `GlpkDistributionSolver`: encapsula a chamada ao GLPK, timeout, parsing e tratamento de falhas.
- `DistributionSolver` contract: permite alternar estratégias de solução sem acoplar a aplicação a uma implementação única.
- `IncompatibilityPair` e rules customizadas: protegem a integridade do domínio ao impedir pares inválidos ou duplicados.

A aplicação também registra telemetria das execuções, como driver utilizado, duração, fallback, candidatos testados e diagnósticos do solver. Isso facilita auditoria, depuração e evolução do algoritmo.

## Regras de negócio implementadas

- Um colaborador não pode ser alocado acima da capacidade configurada por box.
- Colaboradores incompatíveis não devem ficar no mesmo box.
- O algoritmo busca reduzir a diferença de produtividade entre o box mais forte e o mais leve.
- A distribuição automática considera rotatividade, penalizando colaboradores com participação recente.
- O histórico de boxes influencia a pontuação para evitar repetição excessiva.
- Falhas de pré-condição ou de solver são persistidas como execuções auditáveis.

## Como rodar localmente

### Pré-requisitos

- PHP 8.3+
- Composer
- Node.js 20+
- NPM
- MySQL/MariaDB ou SQLite configurado no Laravel
- Opcional: GLPK instalado e disponível como `glpsol`

### Instalação

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Configure as variáveis de banco no `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=teambalancer
DB_USERNAME=root
DB_PASSWORD=
```

Configure também o usuário administrativo inicial, se desejar alterar os valores padrão:

```env
SUPER_ADMIN_EMAIL=admin@example.com
SUPER_ADMIN_PASSWORD=password
```

Execute as migrations e seeders:

```bash
php artisan migrate --seed
```

Compile os assets:

```bash
npm run build
```

Inicie a aplicação:

```bash
php artisan serve
```

Acesse o painel em:

```text
http://127.0.0.1:8000/admin
```

## Ambiente de desenvolvimento

O projeto possui um script que sobe servidor, fila, logs e Vite em paralelo:

```bash
composer run dev
```

Também é possível executar separadamente:

```bash
php artisan serve
php artisan queue:listen --tries=1 --timeout=0
npm run dev
```

## Configurações opcionais

### Google OAuth

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=
```

### Justificativa com IA

```env
OPENAI_API_KEY=
OPENAI_JUSTIFICATION_MODEL=gpt-5.2
OPENAI_JUSTIFICATION_ENABLED=false
```

Quando habilitado, o sistema dispara um job após uma distribuição bem-sucedida e salva uma justificativa resumida para o usuário administrativo.

### Solver GLPK

Por padrão, o projeto usa o solver em PHP. Para usar GLPK:

```env
BOX_DISTRIBUTION_SOLVER=glpk
BOX_DISTRIBUTION_AUTOMATIC_SOLVER=glpk
BOX_DISTRIBUTION_GLPK_BINARY=glpsol
BOX_DISTRIBUTION_SOLVER_TIMEOUT=10
BOX_DISTRIBUTION_SOLVER_FALLBACK=php
```

Caso o GLPK falhe ou exceda o timeout, a aplicação pode voltar para o solver PHP, mantendo a operação disponível.

## Testes

Execute a suíte automatizada com:

```bash
composer test
```

Ou diretamente:

```bash
php artisan test
```

A cobertura inclui testes de domínio, resources do Filament, serviços de distribuição, analytics, integração de IA, parser GLPK e value objects.

## Estrutura de pastas relevante

```text
app/
  Data/                         DTOs de retorno da aplicação
  Enums/                        Status e enums de domínio
  Filament/                     Resources, pages e customizações do painel
  Jobs/                         Processamento assíncrono
  Models/                       Models Eloquent
  Policies/                     Regras de autorização
  Rules/                        Validações customizadas
  Services/                     Regras de negócio e integrações
  ValueObjects/                 Objetos de valor do domínio
config/
  box_distribution.php          Configurações do módulo de distribuição
database/
  migrations/                   Estrutura de banco
  seeders/                      Dados iniciais e permissões
resources/
  views/                        Views Blade e páginas customizadas
tests/
  Feature/                      Testes de comportamento e integração
  Unit/                         Testes unitários
```

## Diferenciais técnicos

Alguns pontos de engenharia presentes no projeto:

- Desenvolvimento backend em Laravel moderno.
- Organização de domínio fora da camada de apresentação.
- CRUD administrativo produtivo com Filament.
- Autorização granular por policies, roles e permissions.
- Processamento assíncrono com queues.
- Integração HTTP com serviço externo.
- Testes automatizados para regras críticas.
- Modelagem relacional com migrations, factories e seeders.
- Tratamento de falhas, fallback e telemetria operacional.
- Construção de uma solução orientada a problema real de negócio.

## Autor

Desenvolvido por **Henrique Mariano**.

