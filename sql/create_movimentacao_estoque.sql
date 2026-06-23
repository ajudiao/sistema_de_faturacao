-- Cria a tabela movimentacao_estoque caso não exista
CREATE TABLE IF NOT EXISTS movimentacao_estoque (
  Cod_movimentacao INT UNSIGNED NOT NULL AUTO_INCREMENT,
  Cod_produto INT NOT NULL,
  Cod_armazem INT NOT NULL,
  Tipo_movimentacao VARCHAR(50) NOT NULL,
  Quantidade INT NOT NULL,
  Referencia VARCHAR(255) DEFAULT NULL,
  Observacao TEXT DEFAULT NULL,
  Data_movimentacao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (Cod_movimentacao),
  INDEX (Cod_produto),
  INDEX (Cod_armazem)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
