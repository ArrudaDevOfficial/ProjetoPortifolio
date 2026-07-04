# Identidade visual da marca no shell do SGT

## Contexto

O SGT (Laravel + Tailwind + Alpine) é o dashboard interno usado pela RafaMarketingg. Uma landing page separada para a mesma cliente já definiu e validou um design system a partir da identidade dela (logo, feed): paleta, tipografia, um elemento assinatura ligado ao floreio do logo, e animações com propósito. O logo usado no SGT (`public/images/logo.png`) confirma a mesma identidade: um "R" preto com um floreio laranja/coral à esquerda e um floreio roxo/índigo à direita.

Hoje o shell logado do SGT (`resources/views/layouts/app.blade.php`) usa cores genéricas sem relação com a marca: sidebar em `#111827`, gradiente `#233ce6 → #ff1b6c` no topo/botões/estado ativo do menu, fundo de conteúdo `bg-gray-100`, fonte única Figtree em tudo.

Esta spec cobre a primeira leva: propagar os tokens da marca para o **shell logado** (sidebar, header, fundo, menu). Não cobre views internas, telas de auth, nem a welcome page — essas ficam para specs futuras.

## Decisões

Reunidas durante o brainstorming com o usuário:

- **Paleta**: reaproveitar os 5 tokens já validados na landing, não redesenhar a partir do logo isolado.
  - `black`: `#0a0a0a`
  - `beige`: `#f2efe9`
  - `orange`: `#ff6b35`
  - `magenta`: `#e8348f`
  - `purple`: `#5b3df0`
- **Escopo**: só o layout logado (sidebar/header/main). Auth, welcome e views internas ficam fora desta leva.
- **Elemento assinatura**: uma "accent-bar" — faixa fina (~3px) com gradiente `orange → magenta → purple` — reaproveitada no header das páginas internas e no destaque do menu ativo/gradientes existentes. Não criar um SVG de floreio customizado nesta leva.
- **Tipografia**: manter Figtree como fonte de corpo. Adicionar uma fonte display (Anton) só para títulos de página (conteúdo do slot `$header` no shell). Não portar o sistema completo de 3 fontes da landing.
- **Fundo do dashboard**: `bg-brand-beige` como fundo principal do conteúdo, substituindo `bg-gray-100`.
- **Sidebar**: permanece escura, mas usando o preto real da marca (`bg-brand-black` / `#0a0a0a`) em vez de `#111827`.
- **Motion**: sem fade-in de scroll nem stagger (não é uma landing, é uma ferramenta de produtividade). Só padronizar o easing das transições de interação já existentes (toggle da sidebar, hover de menu, dropdown) com uma curva "expo-out" (`cubic-bezier(0.16, 1, 0.3, 1)`).

## Design

### 1. `tailwind.config.js`

Adicionar ao `theme.extend`:

```js
colors: {
  brand: {
    black:   '#0a0a0a',
    beige:   '#f2efe9',
    orange:  '#ff6b35',
    magenta: '#e8348f',
    purple:  '#5b3df0',
  },
},
fontFamily: {
  sans: ['Figtree', ...defaultTheme.fontFamily.sans],   // inalterado
  display: ['Anton', ...defaultTheme.fontFamily.sans],  // só títulos de página
},
```

### 2. Fonte Anton

Carregar via bunny fonts (mesmo provedor já usado para Figtree, evita adicionar nova infra de fontes) no `<head>` de `layouts/app.blade.php`, ao lado do link existente do Figtree.

### 3. `resources/css/app.css`

Adicionar em `@layer components`:

```css
.accent-bar {
  height: 3px;
  background: linear-gradient(90deg,
    theme('colors.brand.orange'),
    theme('colors.brand.magenta'),
    theme('colors.brand.purple'));
}
```

Adicionar uma variável de easing no `:root` (ou em `@layer base`):

```css
:root {
  --ease-brand: cubic-bezier(0.16, 1, 0.3, 1);
}
```

### 4. `resources/views/layouts/app.blade.php`

- `<body class="... bg-gray-100">` → `bg-brand-beige`.
- `<aside id="sidebar" ... style="background-color: #111827;">` → `bg-brand-black` (remove o `style` inline, usa classe Tailwind).
- Todo `background: linear-gradient(135deg, #233ce6, #ff1b6c)` (topo da sidebar, `.nav-active`, botão flutuante `#btn-open`) → gradiente da marca: `linear-gradient(135deg, theme(colors.brand.orange), theme(colors.brand.magenta), theme(colors.brand.purple))` — como isso está em `style=""` inline e numa tag `<style>`, vira uma classe utilitária custom (`.brand-gradient`) definida junto do `.accent-bar` no `app.css`, para não duplicar o gradiente em 3 lugares.
- Transições já existentes (`#sidebar`, `#main-content`, `.sidebar-label`, hover do menu) trocam `ease` por `var(--ease-brand)`.
- Bloco `@isset($header)`: o texto do header ganha `font-display`, e logo abaixo do `<header>` é inserida uma `<div class="accent-bar">`.

### 5. Fora de escopo (registrado para specs futuras)

- Telas de auth (`resources/views/auth/*`).
- `welcome.blade.php`.
- `layouts/navigation.blade.php` — parece código morto do scaffold Breeze (não é referenciado por nenhuma view fora dele mesmo); precisa confirmação antes de tocar ou remover, não faz parte desta spec.
- Retrofit de cards nas ~22 views internas que hoje usam `bg-gray-100`/`bg-gray-50` diretamente — ficam com o Tailwind padrão por enquanto.
- Componente `<x-card accent="...">` reutilizável — não entra nesta leva (decisão: "só o shell").

## Teste / verificação

Mudança é puramente visual/CSS, sem lógica de negócio. Verificação:
- `npm run build` (ou `dev`) sem erros de compilação do Tailwind.
- Visualmente: abrir o dashboard logado, conferir sidebar preta, fundo bege, header com título em Anton + accent-bar, gradiente de marca no estado ativo do menu e no botão flutuante, toggle da sidebar com o novo easing.
- Conferir contraste de texto (branco sobre `#0a0a0a`, texto sobre `#f2efe9`) para legibilidade.
