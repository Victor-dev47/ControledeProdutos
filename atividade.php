<?php
session_start();

if (!isset($_SESSION['nomes'])) {
    $_SESSION['nomes']  = array();
    $_SESSION['categoria'] = array();
    $_SESSION['quantidade_em_estoque'] = array();
    $_SESSION['preco']  = array();
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function normaliza_float($s) {
    // strip common formatting added on the client side
    $s = str_replace(array('R$', '.', ' '), '', $s);
    $s = trim(str_replace(',', '.', $s));
    if ($s === '' || !is_numeric($s)) return null;
    return (float)$s;
}

$mensagem = "";
$buscaResultado = null;
$valorTotal = null;
$produtosBaixo = null;


if (isset($_POST['acao'])) {
    switch ($_POST['acao']) {
        case 'cadastrar':
            if (count($_SESSION['nomes']) >= 10) {
                $mensagem = "Limite de 10 Produtos atingido!";
            } else {
                $nome  = trim((isset($_POST['nome'])  ? $_POST['nome']  : ""));
                $categoria = trim((isset($_POST['categoria']) ? $_POST['categoria'] : ""));
                $quantidade = trim((isset($_POST['quantidade_em_estoque']) ? $_POST['quantidade_em_estoque'] : ""));
                $precoS = trim((isset($_POST['preco'])  ? $_POST['preco']  : ""));

                $erros = array();
                if ($nome === "")  $erros[] = "Informe o nome.";
                if ($categoria === "") $erros[] = "Informe a categoria.";

                $quantidadeInt = filter_var($quantidade, FILTER_VALIDATE_INT);
                if ($quantidadeInt === false || $quantidadeInt < 0) $erros[] = "Quantidade deve ser um inteiro ≥ 0.";

                $preco = normaliza_float($precoS);
                if ($preco === null || $preco < 0) $erros[] = "Preço deve ser um número positivo.";

                if (empty($erros)) {
                    $_SESSION['nomes'][]  = $nome;
                    $_SESSION['categoria'][] = $categoria;
                    $_SESSION['quantidade_em_estoque'][] = $quantidadeInt;
                    $_SESSION['preco'][]  = $preco;
                    $mensagem = "Produto cadastrado com sucesso!";
                } else {
                    $mensagem = implode(" ", $erros);
                }
            }
            break;

        case 'buscar':
            $nomeBusca = trim((isset($_POST['nome_busca']) ? $_POST['nome_busca'] : ""));
            if ($nomeBusca === "") {
                $mensagem = "Informe um nome para buscar.";
            } else {
               
                $indice = null;
                foreach ($_SESSION['nomes'] as $i => $n) {
                    if (strcasecmp($n, $nomeBusca) === 0) {
                        $indice = $i;
                        break;
                    }
                }
                if ($indice !== null) {
                    $buscaResultado = array(
                        'nome'  => $_SESSION['nomes'][$indice],
                        'categoria' => $_SESSION['categoria'][$indice],
                        'quantidade_em_estoque' => $_SESSION['quantidade_em_estoque'][$indice],
                        'preco'  => $_SESSION['preco'][$indice],
                    );
                } else {
                    $mensagem = "Produto não encontrado.";
                }
            }
            break;

        case 'media':
            if (empty($_SESSION['preco'])) {
                $mensagem = "Não há produtos cadastrados para calcular o valor total.";
            } else {
                $soma = 0;
                foreach ($_SESSION['preco'] as $p) {
                    $soma += $p;
                }
                $valorTotal = $soma;
            }
            break;

        case 'baixo':
            $produtosBaixo = array();
            foreach ($_SESSION['nomes'] as $i => $n) {
                if (isset($_SESSION['quantidade_em_estoque'][$i]) && $_SESSION['quantidade_em_estoque'][$i] < 5) {
                    $produtosBaixo[] = array(
                        'nome' => $n,
                        'quantidade' => $_SESSION['quantidade_em_estoque'][$i]
                    );
                }
            }
            if (empty($produtosBaixo)) {
                $mensagem = "Não existem produtos com estoque baixo.";
            }
            break;

        case 'excluir':
            $idx = isset($_POST['index']) ? intval($_POST['index']) : null;
            if ($idx !== null && isset($_SESSION['nomes'][$idx])) {
                array_splice($_SESSION['nomes'], $idx, 1);
                array_splice($_SESSION['categoria'], $idx, 1);
                array_splice($_SESSION['quantidade_em_estoque'], $idx, 1);
                array_splice($_SESSION['preco'], $idx, 1);
                $mensagem = "Produto excluído com sucesso.";
            } else {
                $mensagem = "Índice inválido para exclusão.";
            }
            break;

        case 'sair':
            session_destroy();
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
            break;
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastro de Alunos</title>
    <link rel="stylesheet" type="text/css" href="style.css">
</head>
<body>
    <h1>Cadastro de Produtos</h1>

  
    <ul>
        <li><a href="<?php echo $_SERVER['PHP_SELF']; ?>">Cadastrar produto</a></li>
        <li><a href="?menu=listar">Listar produtos Cadastrados</a></li>
        <li><a href="?menu=buscar">Buscar produto pelo nome</a></li>
        <li><a href="?menu=media">Calcular valor total do estoque</a></li>
        <li><a href="?menu=baixo">Produtos com estoque baixo</a></li>
        <li><a href="?menu=sair">Sair</a></li>
    </ul>

    <?php if ($mensagem !== ""): ?>
        <p><?php echo h($mensagem); ?></p>
    <?php endif; ?>

    <?php
 
    $menu = isset($_GET['menu']) ? $_GET['menu'] : '';
    ?>

    <?php if ($menu === '' || $menu === 'cadastrar'): ?>
        <form method="post">
            <input type="hidden" name="acao" value="cadastrar">
            <label>Nome: <input type="text" name="nome"></label><br>
            <label>Categoria: <input type="text" name="categoria"></label><br>
            <label>Quantidade em Estoque: <input type="text" name="quantidade_em_estoque"></label><br>
            <label>Preço: <input type="text" name="preco" id="preco"></label><br>
            <button type="submit">Cadastrar Produto</button>
        </form>
    <?php endif; ?>

    <?php if ($menu === '' || $menu === 'listar'): ?>
        <?php if (!empty($_SESSION['nomes'])): ?>
            <h2>Produtos Cadastrados</h2>
            <table border="1" cellpadding="4" cellspacing="0">
                <tr><th>#</th><th>Nome</th><th>Categoria</th><th>Quantidade em Estoque</th><th>Preço</th></tr>
                <?php foreach ($_SESSION['nomes'] as $i => $n): ?>
                    <tr>
                        <td><?php echo $i+1; ?></td>
                        <td><?php echo h($n); ?></td>
                        <td><?php echo h($_SESSION['categoria'][$i]); ?></td>
                        <td><?php echo h($_SESSION['quantidade_em_estoque'][$i]); ?></td>
                        <td><?php echo h($_SESSION['preco'][$i]); ?></td>
                        <td>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="index" value="<?php echo $i; ?>">
                                <button type="submit" onclick="return confirm('Confirma exclusão?');">Excluir</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p>Não há registros para exibição.</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($menu === 'buscar'): ?>
        <form method="post">
            <input type="hidden" name="acao" value="buscar">
            <label>Nome do Produto: <input type="text" name="nome_busca"></label>
            <button type="submit">Buscar</button>
        </form>

        <?php if ($buscaResultado !== null): ?>
            <h2>Resultado da Busca</h2>
            <p>Nome do Produto: <?php echo h($buscaResultado['nome']); ?></p>
            <p>Categoria: <?php echo h($buscaResultado['categoria']); ?></p>
            <p>Quantidade em Estoque: <?php echo h($buscaResultado['quantidade_em_estoque']); ?></p>
            <p>Preço: <?php echo h($buscaResultado['preco']); ?></p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($menu === 'media'): ?>
        <form method="post">
            <input type="hidden" name="acao" value="media">
            <button type="submit">Calcular valor total do estoque</button>
        </form>
        <?php if ($valorTotal !== null): ?>
            <p>Valor total do estoque: <?php echo number_format($valorTotal, 2); ?></p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($menu === 'baixo'): ?>
        <form method="post">
            <input type="hidden" name="acao" value="baixo">
            <button type="submit">Verificar estoque baixo</button>
        </form>
        <?php if ($produtosBaixo !== null && !empty($produtosBaixo)): ?>
            <h2>Produtos com estoque inferior a 5</h2>
            <ul>
                <?php foreach ($produtosBaixo as $produto): ?>
                    <li><?php echo h($produto['nome']); ?> (<?php echo h($produto['quantidade']); ?> unidades)</li>
                <?php endforeach; ?>
            </ul>
        <?php elseif ($produtosBaixo !== null): ?>
            <p>Não há produtos com estoque baixo.</p>
        <?php endif; ?>
    <?php endif; ?>

</body>
</html>
