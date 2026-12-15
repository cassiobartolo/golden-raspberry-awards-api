<?php

namespace Tests\Feature;

use App\Services\MovieCsvImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Helpers\ProducerNameHelper;
use Tests\TestCase;

class ProducerAwardIntervalTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/producers/awards-intervals';

    private MovieCsvImporter $importer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->importer = app(MovieCsvImporter::class);
        $this->importer->importFromConfig();
    }

    public function test_importa_todas_as_linhas_do_csv_configurado(): void
    {
        $this->assertDatabaseCount('movies', $this->contarLinhasDeDados());
    }

    public function test_resultado_confere_com_o_csv_configurado(): void
    {
        $esperado = $this->calcularEsperadoDoCsv($this->importer->csvPath());
        $resposta = $this->getJson(self::ENDPOINT)->assertOk()->json();

        $this->assertSame($this->ordenar($esperado['min']), $this->ordenar($resposta['min']));
        $this->assertSame($this->ordenar($esperado['max']), $this->ordenar($resposta['max']));
    }

    public function test_resposta_segue_o_formato_do_contrato(): void
    {
        $this->getJson(self::ENDPOINT)
            ->assertOk()
            ->assertJsonStructure(['min', 'max']);
    }

    public function test_metodo_nao_permitido_retorna_405(): void
    {
        $this->postJson(self::ENDPOINT)->assertStatus(405);
    }

    private function contarLinhasDeDados(): int
    {
        $total = 0;
        $arquivo = fopen($this->importer->csvPath(), 'r');
        fgetcsv($arquivo, 0, ';', escape: '');

        while (($linha = fgetcsv($arquivo, 0, ';', escape: '')) !== false) {
            if ($linha !== [null]) {
                $total++;
            }
        }
        fclose($arquivo);

        return $total;
    }

    /**
     * Calcula a resposta esperada lendo o CSV diretamente, sem usar o banco
     * nem o AwardIntervalService, para servir de conferência independente.
     */
    private function calcularEsperadoDoCsv(string $caminho): array
    {
        $vitorias = [];
        $arquivo = fopen($caminho, 'r');
        fgetcsv($arquivo, 0, ';', escape: '');

        while (($linha = fgetcsv($arquivo, 0, ';', escape: '')) !== false) {
            if ($linha === [null]) {
                continue;
            }

            [$ano,,, $produtores, $vencedor] = array_pad($linha, 5, '');

            if (strtolower(trim($vencedor)) !== 'yes') {
                continue;
            }

            foreach (ProducerNameHelper::split($produtores) as $produtor) {
                $vitorias[$produtor][] = (int) $ano;
            }
        }
        fclose($arquivo);

        $intervalos = [];
        foreach ($vitorias as $produtor => $anos) {
            sort($anos);
            for ($i = 1; $i < count($anos); $i++) {
                $intervalos[] = [
                    'producer' => $produtor,
                    'interval' => $anos[$i] - $anos[$i - 1],
                    'previousWin' => $anos[$i - 1],
                    'followingWin' => $anos[$i],
                ];
            }
        }

        if ($intervalos === []) {
            return ['min' => [], 'max' => []];
        }

        $menor = min(array_column($intervalos, 'interval'));
        $maior = max(array_column($intervalos, 'interval'));
        $com = fn(int $valor) => array_values(
            array_filter($intervalos, fn($item) => $item['interval'] === $valor)
        );

        return ['min' => $com($menor), 'max' => $com($maior)];
    }

    private function ordenar(array $lista): array
    {
        usort($lista, fn($a, $b) => [$a['producer'], $a['previousWin']] <=> [$b['producer'], $b['previousWin']]);

        return $lista;
    }
}
