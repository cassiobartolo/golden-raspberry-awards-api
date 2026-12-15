# Golden Raspberry Awards API

API RESTful que lê a lista de indicados e vencedores da categoria **Pior Filme** do Golden Raspberry Awards e informa o produtor com o **maior** e o com o **menor** intervalo entre dois prêmios consecutivos.

## Requisitos

- PHP 8.3 ou superior (extensões `pdo_sqlite`, `mbstring`, `openssl`, `ctype`, `json`, `tokenizer`, `xml`)
- Composer

Não é necessário instalar banco de dados.

## Instalação

```bash
git clone https://github.com/cassiobartolo/golden-raspberry-awards-api.git
cd golden-raspberry-awards-api
composer install
cp .env.example .env        # no Windows (PowerShell): Copy-Item .env.example .env
php artisan key:generate
```

## Executando a aplicação

```bash
php artisan serve
```

A API fica disponível em `http://127.0.0.1:8000`.

Ao iniciar, a aplicação cria as tabelas e importa o arquivo CSV para um banco **SQLite em memória**.

## Endpoint

`GET /api/producers/awards-intervals`

```bash
curl http://127.0.0.1:8000/api/producers/awards-intervals
```

Resposta (`200 OK`) com o arquivo CSV fornecido:

```json
{
  "min": [
    { "producer": "Joel Silver", "interval": 1, "previousWin": 1990, "followingWin": 1991 }
  ],
  "max": [
    { "producer": "Matthew Vaughn", "interval": 13, "previousWin": 2002, "followingWin": 2015 }
  ]
}
```

- `min`: produtor(es) com o menor intervalo entre dois prêmios consecutivos.
- `max`: produtor(es) com o maior intervalo.
- Em caso de empate, todos os empatados são listados.
- Sem produtores com dois ou mais prêmios, `min` e `max` retornam vazios.

Outros métodos HTTP nessa rota retornam `405 Method Not Allowed`, e rotas inexistentes retornam `404`, sempre em JSON.

## Testes de integração

```bash
php artisan test
```

Os testes sobem a aplicação, importam o CSV, chamam o endpoint e comparam a resposta com o resultado calculado diretamente do arquivo. Também verificam a quantidade de registros importados e o retorno `405`.

## Conjunto de dados (CSV)

Por padrão, a aplicação e os testes leem `database/data/Movielist.csv`.

Para usar outro arquivo, defina no `.env`:

```
MOVIES_CSV_PATH=caminho/do/arquivo.csv
```

- O caminho pode ser relativo à raiz do projeto ou absoluto.
- O arquivo deve ter cabeçalho, separador `;` e as colunas `year;title;studios;producers;winner`.
- Após alterar, reinicie o `php artisan serve`.
- Também é possível simplesmente substituir o arquivo padrão.

## Decisões técnicas

- **Banco em memória:** SQLite `:memory:`, conforme o requisito. Em produção eu usaria MySQL ou PostgreSQL. A troca é só configuração, pois o acesso a dados passa pelo Eloquent.
- **Carga a cada inicialização:** o servidor embutido do PHP cria um processo por requisição, e o banco em memória não sobrevive a ele. Por isso a importação roda quando a aplicação sobe (`AppServiceProvider`). Com 206 registros o custo é irrelevante.
- **Modelagem:** relação N:N entre filmes e produtores (`movies`, `producers`, `movie_producer`), pois o cálculo é feito por produtor.
- **Camadas:** `MovieCsvImporter` (carga), `AwardIntervalService` (regra de negócio), controller de ação única (HTTP) e `ProducerNameHelper` (separação dos nomes).
