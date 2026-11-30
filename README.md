# Transface | Controle Patrimonial

Sistema web para gerenciamento de vistorias patrimoniais e solicitações de manutenção da Transface.

## 1. Tecnologias utilizadas

- PHP 8.3
- MariaDB 10.11
- HTML5
- CSS3
- Composer
- Dompdf 3.1
- PDO para conexão com o banco de dados

## 2. Funcionalidades

### Usuários e acessos
- Login com autenticação por senha.
- Perfil administrador.
- Perfil vistoriador vinculado a um setor.
- Controle de acesso conforme o perfil.
- Cadastro e gerenciamento de usuários.

### Controle de vistorias
- Cadastro de vistorias por setor.
- Identificação do responsável.
- Registro de data e observações.
- Histórico e consulta de vistorias.
- Consulta detalhada dos registros.
- Exclusão de vistorias restrita ao administrador.

### Itens vistoriados
- Ar-condicionado.
- Lâmpadas.
- Cadeiras.
- Limpeza do ambiente.
- Televisores.
- Estações de trabalho.

### Controle de manutenção
- Registro de solicitações de manutenção.
- Identificação do setor e do item.
- Descrição do problema.
- Definição do responsável.
- Acompanhamento das situações:
  - Pendente.
  - Em andamento.
  - Resolvido.
- Registro da solução e da data de resolução.
- Histórico e consulta de manutenções.

### Relatórios
- Consulta por período.
- Filtros por setor.
- Indicadores de vistorias e manutenções.
- Exportação de relatórios em CSV, compatível com Excel.
- Geração de relatórios em PDF.

## 3. Setores cadastrados

O ambiente atual possui 19 setores:

### Setores ativos
- Acerto
- Comercial
- Compras
- Contabilidade
- Controladoria
- Escritório/Oficina
- Expedição
- Financeiro
- Gente e Gestão
- Jornada/Controle
- Portaria
- Recepção
- Sala de Reunião 1
- Sala de Reunião 2
- Sala de Segurança

### Setores inativos
- Administrativo
- Almoxarifado
- Barracão Operacional
- Oficina Mecânica

## 4. Requisitos para instalação

- Servidor Linux recomendado.
- PHP 8.3 ou compatível.
- MariaDB 10.11 ou versão compatível.
- Composer.
- Extensão PDO MySQL.
- Extensões PHP exigidas pelas dependências do Composer.
- Servidor Apache ou equivalente.
- HTTPS habilitado para ambiente de produção.

## 5. Estrutura do projeto

- `assets/` - imagens e arquivos visuais.
- `vendor/` - dependências instaladas pelo Composer.
- `config.example.php` - modelo de configuração.
- `db.php` - conexão com o banco de dados e funções de autenticação.
- `login.php` - tela de acesso.
- `index.php` - painel principal.
- `nova_vistoria.php` - cadastro de vistorias.
- `vistorias.php` - histórico de vistorias.
- `nova_manutencao.php` - cadastro de manutenções.
- `manutencoes.php` - histórico de manutenções.
- `relatorios.php` - relatórios do sistema.
- `gerar_pdf.php` - geração de PDF.
- `exportar_relatorio.php` - exportação de relatórios.
- `usuarios.php` - gerenciamento de usuários.
- `schema.sql` - estrutura do banco de dados.

## 6. Instalação

1. Criar um banco de dados MariaDB vazio com o nome definido pela equipe de TI.
2. Importar o arquivo `schema.sql` para esse banco.
3. Configurar o acesso ao banco no arquivo `config.php`, utilizando `config.example.php` como modelo.
4. Instalar as dependências com:

   `composer install --no-dev --optimize-autoloader`

5. Configurar as permissões adequadas dos arquivos e diretórios para o servidor web.
6. Criar os setores necessários no banco de dados.
7. Criar o primeiro usuário administrador utilizando uma senha protegida por `password_hash()` do PHP.
8. Configurar o Apache ou servidor equivalente.
9. Habilitar HTTPS.
10. Testar login, vistorias, manutenções e relatórios antes de liberar o acesso aos usuários.

## 7. Segurança

- Não publicar o arquivo `config.php`.
- Não publicar senhas, credenciais ou dados reais de usuários.
- Não publicar backups do banco de produção.
- Utilizar senhas individuais e fortes.
- Manter o HTTPS habilitado.
- Restringir permissões de acesso aos arquivos.
- Realizar backups periódicos.
- Utilizar credenciais próprias no servidor de produção.

## 8. Observações

O sistema foi desenvolvido e testado inicialmente em ambiente local com Ubuntu, PHP 8.3 e MariaDB 10.11.

Esta documentação acompanha a estrutura atual do projeto. A implantação em servidor corporativo deverá ser realizada ou validada pela equipe de TI.

O arquivo `schema.sql` contém a estrutura das tabelas, sem os registros reais do banco de produção.

---
Projeto: Transface | Controle Patrimonial
