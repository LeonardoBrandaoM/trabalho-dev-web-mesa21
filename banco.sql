-- Banco do Mesa 21
-- Cria as três tabelas do sistema e já deixa 3 mesas de exemplo cadastradas.
-- No InfinityFree o banco já vem criado (ex.: if0_12345678_mesa21): selecione-o no phpMyAdmin e importe este arquivo.
-- Local (XAMPP): cria o banco "mesa21" vazio no phpMyAdmin e importa aqui também.

SET NAMES utf8mb4; -- garante que acento e "ç" não virem caracteres estranhos

-- Conta de cada jogador: login, senha (já em hash) e o saldo de fichas, que
-- começa em 1000 e vai subindo ou descendo a cada mão jogada.
CREATE TABLE jogadores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(60) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  senha_hash VARCHAR(255) NOT NULL,
  saldo INT NOT NULL DEFAULT 1000,
  criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cada mesa define o limite de aposta (mínima e máxima) e a cor do feltro
-- mostrada na tela do jogo. Quem cria/edita mesa mexe só nessa tabela.
CREATE TABLE mesas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nome VARCHAR(40) NOT NULL,
  aposta_min INT NOT NULL DEFAULT 10,
  aposta_max INT NOT NULL DEFAULT 100,
  cor_feltro CHAR(7) NOT NULL DEFAULT '#1b6b3a'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Histórico: uma linha por mão jogada, com quem jogou, em que mesa, quanto
-- apostou e como terminou. É o que alimenta o perfil (histórico) e o ranking.
-- jogador_id com CASCADE: se a conta é excluída, some o histórico junto.
-- mesa_id com RESTRICT: não deixa apagar uma mesa que já tem mão registrada
-- nela, pra não perder o histórico de quem jogou lá.
CREATE TABLE partidas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jogador_id INT NOT NULL,
  mesa_id INT NOT NULL,
  aposta INT NOT NULL,
  resultado ENUM('vitoria', 'derrota', 'empate', '21 natural') NOT NULL,
  pontos_jogador INT NOT NULL,
  pontos_dealer INT NOT NULL,
  variacao INT NOT NULL,
  jogada_em DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (jogador_id) REFERENCES jogadores(id) ON DELETE CASCADE,
  FOREIGN KEY (mesa_id) REFERENCES mesas(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Três mesas de exemplo, já com limites diferentes, pra não começar com a
-- lista de mesas vazia.
INSERT INTO mesas (nome, aposta_min, aposta_max, cor_feltro) VALUES
('Mesa Iniciante', 10, 50, '#1b6b3a'),
('Mesa Clássica', 50, 200, '#14466b'),
('Mesa VIP', 200, 1000, '#6b1430');
