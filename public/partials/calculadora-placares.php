<section class="placares-card" aria-labelledby="titulo-placares">
    <h2 id="titulo-placares">CALCULADORA DE PLACARES</h2>

    <p>Digite até dois placares hipotéticos. O resumo considera os jogos preenchidos com placares válidos.</p>

    <form id="calculadora-placares">
        <table class="placares-tabela" aria-labelledby="titulo-placares">
            <thead>
                <tr>
                    <th scope="col">Jogo</th>
                    <th scope="col">Seu time</th>
                    <th scope="col">Adversário</th>
                    <th scope="col">Resultado</th>
                </tr>
            </thead>
            <tbody>
                <?php for ($jogo = 1; $jogo <= 2; $jogo++): ?>
                    <tr>
                        <th scope="row"><?= $jogo ?></th>
                        <td>
                            <input class="placares-input"
                                   type="number" min="0" max="99" step="1"
                                   aria-label="Gols do seu time no jogo <?= $jogo ?>"
                                   data-gols-time>
                        </td>
                        <td>
                            <input class="placares-input"
                                   type="number" min="0" max="99" step="1"
                                   aria-label="Gols do adversário no jogo <?= $jogo ?>"
                                   data-gols-adversario>
                        </td>
                        <td data-resultado>—</td>
                    </tr>
                <?php endfor; ?>
            </tbody>
        </table>

        <dl class="placares-resumo" aria-live="polite">
            <div><dt>Pontos</dt><dd><output id="placares-pontos">0</output></dd></div>
            <div><dt>Saldo de gols</dt><dd><output id="placares-saldo">0</output></dd></div>
            <div><dt>Aproveitamento</dt><dd><output id="placares-aproveitamento">—</output></dd></div>
        </dl>
    </form>
</section>
