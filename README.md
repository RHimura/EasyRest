**EasyRest**

Sistema web simples para gerenciar reservas, cardápio, mesas e usuários de um restaurante.

**Descrição**

- **Propósito:** Fornecer um painel para clientes fazerem reservas, para gerentes/administradores gerenciarem mesas, cardápio, pagamentos e logs.
- **Tecnologias:** PHP (back-end), MySQL (banco de dados), HTML/CSS/JavaScript (frontend).

**Requisitos**

- **PHP:** instalado (versão compatível com seu ambiente — 7.4+ recomendado).
- **Servidor web:** Apache/IIS ou usar o servidor embutido do PHP para desenvolvimento.
- **Banco de dados:** MySQL/MariaDB.

**Instalação e execução (desenvolvimento)**

1. Coloque o conteúdo deste repositório na raiz do seu servidor web ou clone/copiar para a pasta pública do servidor.
2. Configure as credenciais do banco de dados editando o arquivo `conexao.php` na raiz do projeto.
3. Importe o esquema/tabelas do banco de dados (se você tiver um dump SQL). Se não houver dump, crie um banco vazio e ajuste as tabelas conforme seu modelo.
4. Em desenvolvimento, você pode usar o servidor embutido do PHP a partir da pasta do projeto


Em seguida abra `http://localhost:8000/` ou páginas específicas como `landingpage/index.php` no navegador.

**Configuração do banco de dados**

- Abra `conexao.php` e atualize as variáveis de host, usuário, senha e nome do banco.
- Se você ainda não tem as tabelas, adicione/importe um arquivo SQL com a estrutura do projeto (se tiver disponível).

**Como usar (páginas principais)**

- **Acesso público / landing page:** `landingpage/index.php`
- **Login:** `login/login.php` (validação em `login/validaLogin.php`)
- **Cadastro de cliente:** `cadastro/cadastro.php` (validação em `cadastro/validaCadastro.php`)
- **Fazer reserva:** `reserva/reserva.php` / `reserva/reserva_submit.php`
- **Painel do cliente:** `usuario/painel_cliente.php`
- **Painel do gerente:** `gerente/painel_gerente.php`
- **Painel do administrador:** `administrador/painel_admin.php`

**Estrutura do projeto (resumo)**

- `conexao.php` : arquivo de conexão com o banco de dados.
- `landingpage/` : arquivos da página inicial.
- `login/`, `cadastro/`, `reserva/`, `usuario/`, `administrador/`, `gerente/` : áreas e páginas por tipo de usuário.
- `img/` : imagens do projeto.
- `scripts/` : utilitários e scripts de manutenção.

**Boas práticas / segurança**

- Nunca coloque credenciais reais em repositórios públicos. Use variáveis de ambiente ou um arquivo de configuração fora do webroot.
- Valide e sanitize entradas do usuário para evitar SQL injection e XSS.
- Use HTTPS em produção.

**Contribuição**

- Abra issues descrevendo bugs ou melhorias desejadas.
- Para contribuições por pull request, mantenha commits pequenos e descritivos.

**Licença**

- Este projeto está protegido por direitos autorais. Consulte o arquivo `LICENSE` na raiz do repositório para detalhes.

- Aviso: todos os direitos reservados. Nenhuma parte deste software pode ser reproduzida, distribuída, modificada ou utilizada de qualquer forma sem autorização expressa por escrito do detentor dos direitos. Para pedir permissão de uso, contate: `bernardodiegues@hotmail.com`.

**Contato**

- Para dúvidas ou suporte, adicione uma issue no repositório ou contate o autor do projeto.
