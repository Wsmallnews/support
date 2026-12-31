## Support Package（wsmallnews/support）

`wsmallnews/support` 是 Wsmallnews 生态的基础 Filament 插件包，为 cms、shop、user 等扩展包提供基类、工厂方法与注册表。命名空间根 `Wsmallnews\Support`，视图前缀 `sn-support`，配置 `config/sn/support.php`。

本文件只写**契约与速查**。用法与配置项见包内 `README.md`。

### 不能违反的硬性契约

1. **模型继承 `SupportModel`**，不要直接继承 `Illuminate\Database\Eloquent\Model`。
2. **组件优先用工厂方法**（`FormComponents` / `FilterComponents` / `ActionComponents` / `ColumnComponents`），工厂已应用配置；用了工厂就不要再手写 `disk()` / `visibility()` 等默认值。
3. **站点资源**：模型继承 `SupportModel` 即带 `BelongsToSite` + `BelongsToPartition`（`site` / `partition` 两列）；Resource 查询经 `applyScopeToQuery()`；CreatePage 必须 `mutateFormDataBeforeCreate` 写入 `site` 与 `partition`。
4. **站点只有两轴**：`site`（由 panel 派生）与 `partition`（站内分区，默认 `main`）；没有 `scope_type` / `scope_id`，**禁止**手写 `where('site', ...)` 绕过租户规则。
5. **枚举状态字段统一 `FormComponents::enumsToggleButtons()`**，禁止 Radio / Select 做状态字段；状态枚举必须实现 `HasColor` / `HasIcon` / `HasLabel` + `use EnumHelper`。
6. **hardcode 中文 label 禁止**：一律走翻译 key（`<资源>_table.<field>` / `<资源>_form.<field>` / `<资源>_status.<case>`）。
7. **`CanPagination` 已包含 `WithPagination`**，不要再单独 use `WithPagination`。
8. **模块级注册表都用模块 id 作为 key**（= 插件 id，如 `sn-cms`）；同一 id 重复注册视为覆盖。

### 组件工厂

#### FormComponents

```php
use Wsmallnews\Support\Filament\Forms\FormComponents;

FormComponents::markdownEditor('description');
FormComponents::richEditor('content');

FormComponents::enumsToggleButtons(XxxStatus::class, 'status');  // 状态字段
FormComponents::orderColumnInput();                              // 排序字段
FormComponents::contentTypeGroup(types: [...], defaultType: ...); // 多态 content 关联
```

- 上传组件统一使用 `Wsmallnews\Media\Filament\Forms\MediaPicker` / `FilePicker`，读取统一走 `media_url()` / `media_urls()`（默认不查库，列表无需 `media_preload()`）；仅在调用 `resolvedUrl()` / `downloadUrl()` 的列表上用 `media_preload()`，服务端读本地私有文件用 `media_path()`。
- 编辑器组件自动应用 `form_components.editor`（maxLength、附件盘/可见性/大小、toolbar、浮动工具栏、textColors）。
- `contentTypeGroup()` 内部完成 content 关联的读写，Create/Edit 页面无需任何 content 处理代码；`images` 类型使用 `MediaPicker`，存 JSON 媒体值对象数组。

#### FilterComponents

```php
FilterComponents::statusFilter(XxxStatus::class);        // 枚举下拉
FilterComponents::morphFilter(...);                      // 多态 + 关键词
FilterComponents::createUpdateRangeFilter();             // created_at + updated_at
FilterComponents::dateTimeRangeFilter('published_at', '发布时间');
```

#### ActionComponents

```php
ActionComponents::deleteAction();
ActionComponents::editAction();
ActionComponents::toggleAction(Enum::class, 'status');   // 枚举恰好 2 个 case
ActionComponents::switchAction(Enum::class, 'status');   // > 2 个 case，弹 Select
ActionComponents::bulkAction(name: 'bulk_enable', process: fn ($action, $record) => ...);
ActionComponents::recordActions([...]);                  // 按配置决定是否包 ActionGroup
ActionComponents::toolbarActions([...]);                 // 按配置决定是否包 BulkActionGroup
```

`bulkAction()` 已内置逐条 try/catch 与失败计数，闭包内只管单条记录逻辑。

#### ColumnComponents

```php
ColumnComponents::contentColumn('content', '内容');   // Textarea 直显，富文本/Markdown 弹框
ColumnComponents::modelColumn('name', '名称', fn ($record) => $record);
ColumnComponents::relationColumn('user.name', '用户', fn ($record) => $record->user);
ColumnComponents::morphColumn('causer_type', '操作人', fn ($r) => $r->causer, fn ($r) => $r->causer_type, fn ($r) => $r->causer_id);
```

### Filament Resource 五层结构

```
Resources/Xxxs/
├── BaseResource.php        # abstract：本包资源全部默认值，不定义 getPages()
├── XxxResource.php         # final：getPages() + 配置模式入口
├── Pages/                  # List / Create / Edit / (View)
├── Schemas/XxxForm.php     # 静态 configure()
└── Tables/XxxsTable.php    # 静态 configure()
```

- **BaseResource**：`getModel()` 必须走 `Utils::getModel()`（模型可经 `config('sn.{包名}.models.xxx')` 替换，这是资源能被复用的前提）；标签用 `static::$xxx ?? 翻译key`；`form()` / `table()` 委托给 `Schemas` / `Tables`。
- **XxxResource**：只做 `getPages()` 与 `CanBeConfigured`（`$configurationClass` 与 scope 契约由 `BaseResource` 声明），不定义默认值。自定义资源继承 `BaseResource` 时只需 `use CanBeConfigured;`。
- **Pages**：`$resource` 写死指向 final 类；具体页面用 `CanBeConfigured` 从注册声明取 scope（抽象 Base 不带 scope trait）。
- **继承即自建 Pages**：其他包 `extends BaseResource` 时必须自建 Pages 并把 `$resource` 指向自己的类；不想自建就直接注册 `XxxResource::class` 并用插件 customProperties 覆盖 form / table。

### Table / Form 规范

**Table 方法顺序**（固定）：

```php
return $table
    ->columns([...])
    ->reorderable('order_column', direction: '...')   // 仅含 order_column 的表
    ->defaultSort('...', '...')
    ->searchPlaceholder(__(...))
    ->filtersFormWidth(Width::Medium)
    ->filters([...])
    ->recordActions([...ActionComponents::recordActions([...])])
    ->toolbarActions([...ActionComponents::toolbarActions([...])]);
```

- 列顺序：`id` → 主体识别列 → 业务属性 → 关联/badge → counter → `order_column` → `status` → `published_at` → `created_at` → `updated_at`。
- `id` 列固定 `->label('ID')->searchable()->sortable()->alignCenter()->toggleable()`。
- **status 列必须 `->badge()`**；`order_column` 列不加 `sortable()`。
- filters 顺序：业务筛选 → `...FilterComponents::createUpdateRangeFilter()` → `TrashedFilter::make()`（仅软删除表）。

**Form 规范**：

- **禁止 `Schemas\Components\Flex` 侧边栏布局**；所有字段必须在 Section 内，不裸放顶层。
- 只有一个 Section 时基础字段直接放其中；多个 Section 时 order_column / status 放最上面的业务主体 Section。
- Section 用 `->columns(2)->columnSpanFull()`。

### order_column

| 层 | 规则 |
|---|---|
| 迁移 | `unsignedInteger('order_column')->nullable()` + 索引 |
| 模型 | `use Models\Concerns\HasOrderColumn`：creating 时为空则填 `max + 1`；需要隔离序号覆盖 `modifyOrderColumnQuery()` |
| 表单 | `FormComponents::orderColumnInput()`，保留字段可微调，**不隐藏** |
| 表格 | `->reorderable('order_column', direction: X)` 与 `->defaultSort('order_column', X)` **方向必须一致**，否则拖拽后顺序颠倒 |

默认方向：内容型（新内容优先）`desc`；配置型（顺序稳定）`asc`。改完必须核对前端 Livewire 组件的排序方向。

### 枚举色板

| 语义 | 颜色 | 图标（一律 `Heroicon::Outlined*`） |
|---|---|---|
| 正常 / 已发布 / 上架 | `primary` | `OutlinedCheckCircle` / `OutlinedEye` / `OutlinedArrowUp` |
| 隐藏 / 草稿 | `gray` | `OutlinedEyeSlash` / `OutlinedClipboardDocumentList` |
| 禁用 / 下架 / 拒绝 | `danger` | `OutlinedNoSymbol` / `OutlinedArrowDown` / `OutlinedShieldExclamation` |
| 待审核 | `warning` | `OutlinedDocumentCheck` |

- 相同状态语义 → 相同颜色 + 相同图标。
- 禁止 solid 常量与字符串图标；枚举结构：`enum X: string implements HasColor, HasIcon, HasLabel` + `use EnumHelper`。

### SupportModel：站点（site）与分区（partition）

```php
class Post extends SupportModel
{
    // use BelongsToSite, BelongsToPartition（SupportModel 已带）
    // siteContext() / forSite() / tenant() / forTenant() / allTenants() / tenantAggregate()
}
```

- 行归属只有两列：`site`（站点 key，默认取派生它的 panel id，可在 `snSite()` 中用 `->key('main')` 固定）与 `partition`（站内分区，默认 `main`）。`scope_type` / `scope_id` 已整体删除，不得再出现在模型、迁移或配置里。
- 站点由 panel 派生（`SiteRegistry::forPanel($panel)`），没有 `sn-sites.php`，零配置可用；`snSite(fn (SiteConfig $site) => $site->key('main'))` 可把站点 key 与 panel id 解耦，panel 改名后旧数据仍按同一 key 读取。panel 上下文里 site 必有、frontend 为 null。
- 模型 `use BelongsToSite, BelongsToPartition`（`SupportModel` 已带）：创建时 `site` 为空则自动取当前 `SiteContext`。
- 查询入口：`siteContext($partition = null)`（当前站点，可选分区）/ `forSite($siteKey, $partition, $withTenant)`（显式站点，也接受 `['site' => ..., 'partition' => ...]` 数据空间数组）/ 租户轴 `tenant()` / `forTenant($id)` / `allTenants()` / `tenantAggregate()`。**禁止**手写 `where('site', ...)` 绕过租户规则。
- Filament 侧：`RequiresConfiguration`（未注册时 `getPartition()` 抛可读异常）、`CanBeConfigured`（partition/relatedPartition 由注册声明解析；站点读当前 `SiteContext`）、`Resources\Concerns\ScopedQueries`（`applyScopeToQuery()` 用上下文站点 + 注册分区，租户交给 Filament 全局作用域或补 `whereNull(team_id)`）、`Resources\Concerns\Pages\ForwardsResourceDataSpace`（页面把分区/关联分区转发给资源，`getDataSpace()` 直接返回 `['site' => ..., 'partition' => ...]` 供写入行数据合并）。
- 公用全局资源（member、user）不按站点分表；只有需要多份实例的资源（post、product、link）才声明分区。
- 配置错误直接抛 `InvalidSiteException` / `InvalidScopeException`，不回落 `default`。

### 插件注册（RegistersSites）

插件的资源/页面注册到 panel 的站点，每个组件注册一次；插件在这里声明的只是**前端入口**与**分区**：

```php
CmsPlugin::make()
    ->frontend(fn (FrontendConfig $f) => $f
        ->prefix('cms')
        ->domain('a.example.com')
        ->options(['feed' => ['enabled' => false], 'search' => ['display' => 'page']]))
    ->resources([
        PostResource::class,
        [LinkResource::class, ['key' => 'footer', 'partition' => 'footer']],
    ])
    ->pages([FooterNavigationPage::class]);
```

- `frontend()`：`frontend(?Closure $configure)`；可配置 `domain` / `prefix` / `routeNamePrefix` / `middleware` / `authGuard` / `authUserType` / `routable` / `label` / `option()` / `options()`。一个插件在一个站点只有一个前端入口；不同插件各有自己的入口（cms 的 `/cms`、shop 的 `/shop`），按 host + 路径模板匹配（段数多的前缀优先，同前缀精确域名优先于通配）。`domain` / `prefix` 可带租户占位符 `{tenant:slug}`（只支持这一种写法，按 slug 解析）：域名里如 `{tenant:slug}.example.com`，前缀里如 `{tenant:slug}`、`{tenant:slug}/shop`；嵌套前缀允许，由使用方决定 URL 结构；`prefix` 传空串或 `/` 表示占域名根（匹配任意路径，优先级最低），子域名模式可直接把首页放在域名根。模块自己的行为配置放在这里，`Site::getFrontendOption($module, $name, $default)` 读取时优先该 frontend 的 options，再回落模块 config 的 `options`。
- 条目三形态：裸类名 / `Class => [overrides]` / `[Class, [overrides]]`。同一个类要多份实例时必须自带 `key`（不同路由/不同分区）。
- 配置 key 由插件 id + 类名或显式 `key` 派生；同一 panel 内 `(class, key)` 重复、slug 重复都会注册期抛。
- **条目只允许 `partition`，不允许 `site` / `scope_type` / `scope_id`**：站点永远是 panel 的，分区只负责在站内命名数据切片。
- 跨资源读取用 `related_partition`（如 `['composition' => 'post']`）；未配置的 key 回退自身分区，声明的分区不存在则查询为空。
- 后台默认值优先级：条目 `overrides` > 插件 `defaultNavigationGroup()`；多站点靠 panel 各自的 site label 区分。


### 注册表速查（存储 `module => siteId`；读取必须显式传 `$module` + `Site`）

| 能力 | 入口 | 主要方法 |
|---|---|---|
| 内容编排 | `CompositionRegistry` | `register($module, ['type' => ..., 'component' => ...])`、`registerPurposes()`、`getTypeForms()` |
| 搜索 | `Search` | 写 `config($module, $config, $site)` / `registers($module, ...)`；读 `search($query, $site)` / `resolvePage($site)` |
| Sitemap | `Sitemap` | 写 `config($module, ...)` / `registers($module, ...)` / `robots($module)` / `robotsUsing($closure)` / `routes($module, $site)`；读 `render($site)` / `flush($site)` |
| Feed | `Feed` | 写 `config($module, ...)` / `register($module, $name, [...], $site)` / `routes($module, $site)`；读 `getFeeds($site)` / `render($site)` / `flush()` |
| SEO | `Seo` | `config($module, [...], $site)` / `init($module)` / 链式 `title()` 等 / `render()` |
| 定时任务 | `ScheduledTask` | `registers($morphType, [...])` / `scheduleRepeater()` |
| 模块身份 | `ModuleRegistry` | `register(new Module(id, namespace, plugin))` / `moduleOf()` / `require()` |

要点：

- 一个站点可以挂多个模块：注册按 `module + site` 分区，读取同样先传 `$module`、再传 `Site`（如 `Search::search($module, $site, $query)`）。注册表不会从站点或 preferred frontend 反推模块，调用处必须知道归属并显式传入。
- 注册表都要求模块 id 已登记（`ModuleRegistry`），拼错 id 应当报错而不是静默失效。
- **同一站点同名流重复注册 = 整条覆盖**（Feed 的 name 是 URL 段）。
- 内容变更后主动调 `Sitemap::flush($module, $site)` / `Feed::flush()`（缓存键含租户、站点、请求 host、模块）。
- **Search 来源的 `url` 只能由注册方提供**，默认无链接——前端搜索永不产生后台 panel 地址。
- 相同 key 重复注册 = 覆盖（应用可借此替换包内置来源）。

### Money（金额）

- 存储：数据库一律存**最小货币单位整数**（分），列 `unsignedBigInteger`；JSON 金额明细（`amount_fields` 等）同样存整数分。
- 代码里的金额一律是 `Money\Money`（moneyphp/money），经 `sn_money()`（`MoneyManager`）构造与运算：`fromMinor(int, $currency)`（分）、`fromDecimal('10.00', $currency)`（表单十进制，超出币种位数四舍五入）；**禁止**把字符串/浮点直接传给运算方法，`of()` 只接受 `Money|int`。
- 运算：`add` / `subtract` / `sum`（同币种，混币种抛 `SupportException`）、`multiply($money, int|'0.85', $rounding)`（数量或比例，只取整一次）、`allocate()`（余数分配，总额不丢分）；**禁止**浮点运算后入库。
- 币种来源：**只有站点**。安装级 `sn.support.currencies` 是 `default` + `enabled`：`enabled` 做白名单（校验站点声明、生成汇率同步币对），`default` 只在站点没有声明默认币种时兜底。站点币种块 `default` + `enabled`：站点 `options.currencies` 整块 > 所属模块 `options.currencies` 整块，`enabled` 省略时回落安装级白名单，两者都必须落在白名单内，`default` 必须属于 `enabled`。业务包注册站点时在 `SiteRegistry::register()` 内即校验（`CurrencyResolver::forSite()`）。需要当前站点币种/列表用 `app(CurrencyResolver::class)->default()` / `enabled()` / `assertSupported()`，无站点即抛 `InvalidSiteException`，不要自己读配置拼链。
- 转换器：单值列 `MoneyCast::class.':currency'` 绑定行内币种列（仅为**单据快照**表：订单、支付、退款）；没有绑定列的 `MoneyCast::class` 优先按行的数据空间（`site` → `CurrencyResolver::forSiteKey()`）取站点默认币种，行不在任何站点内才用当前上下文（无上下文即抛错）。JSON 金额集合用 `MoneyFieldsCast::class.':currency'`。读出一律 `Money`；写入只接受 `Money` 或整数分，十进制字符串会抛异常——表单必须经 `FormComponents::money()` 先转 `Money`。
- 定价表不带 `currency` 列：商品、规格、附加项、优惠券、运费等可编辑的定价对象，主表金额列一律是**站点默认币种**的裸金额（`sn_products.currency` / `sn_product_extras.currency` 已因此删除）；只有订单、支付、退款这类需要固化交易币种的单据才自带 `currency`。
- 多币种定价：定价对象 use `HasPrices`，专属价存 `sn_prices`，一行 = 一个字段（`priceable` 多态 + `currency` + `field` + `amount`），主表价格列是站点默认币种的价格。**trait 只认「字段名 + 值」，不认识 `price` / `original_price` 等具体名字**，调用处必须显式传字段与币种：`setSpecific($currency, $field, Money)`、`setSpecifics($currency, [field => Money|null])`（null = 删行）、`specific($currency, $field)`、`forgetSpecific($currency, ?$field)`。金额币种必须等于行币种，否则抛 `SupportException`。按币种取价用单字段报价 `Pricer::quote($owner, $baseMoney, $currency, $field)`（专属价 > 同币种原价 > 按汇率换算一次，返回 `FieldQuote` 含 `amount`/`rate`/`converted`/`specific`），多字段用 `quoteMany()`；配对与回落链由调用方服务编排。字段级回落：某字段无专属价就按汇率换算，留空 = 删行，不保存换算参考价。定价对象之间默认互不回落（规格组合自己定价）。
- 登记与后台页：需要专属价的模型由所属包在 `packageRegistered()` 用 `PriceableRegistry::register(Priceable::make(模型)::class)->label()->query()->groups([...]))` 登记（主体 → `PriceGroup` 价格组 → `PriceField(name, label, column, ?base)` 字段）；每个主体继承 `BaseCurrencyPricingResource` 建一个资源，随所属包的 Bundle 注册。业务包自己的表单和列表里不要出现币种切换。
- 后台币种：面板就是一个站点，`ResolvePanelSiteContext` 已绑定 `SiteContext`；`FormComponents::money()` / `ColumnComponents::moneyColumn()` 未显式传 `currency` 时直接读 `app(CurrencyResolver::class)->default()`，无站点上下文直接抛错（不再借用系统币种）。非组件逻辑（区间筛选、手工比较）同样用 `app(CurrencyResolver::class)->default()`；不要写 `forSite(app(SiteContext::class)->requireSite())['default']`。明确持有 `Site` 时用 `forSite($site)`，按行的 `site` 列用 `forSiteKey($row->site)`。
- 站点默认币种变更：不做自动检测/拦截（无缓存指纹、无中间件、无启动期校验）；只保留手动命令 `sn-support:change-base-currency --site=ID|--all --from=旧币种`，只换算经 `PriceField::column` 登记的列，**不幂等**（没有指纹，重复执行会重复换算）。**凡是裸存站点默认币种金额的列都必须登记**，否则换算命令不会处理。
- 汇率：表 `sn_exchange_rates`（每个有序币对一行）是汇率的唯一来源，`sn-support:exchange-rate:sync` 按来源抓取并维护 `currencies.enabled` 之间的全部币对，每次新值追加到 `sn_exchange_rate_histories`；后台手工维护的行（`is_manual`）同步不覆盖。查不到汇率抛 `SupportException`，没有静态配置兜底；抓取来源经 `ExchangeRateProviderManager::extend()` 注册。读取不可替换：业务包不要绕过这张表自带汇率来源。`exchangeRate()` / `convertMinor()` / `convert()` 只按系统启用货币 `currencies.enabled` 校验货币代码（不通过抛 `InvalidCurrencyException`）；站点是否开放某个货币由调用方先用 `CurrencyResolver::assertSupported()` 校验。换算结果落库时把用到的汇率一起快照，回退按快照算。
- 展示只走 `format($money)` / `symbol()` / `formatParts($money)`，全部只接受 `Money`；符号与千分位禁止入库。后台表单用 `FormComponents::money()`（真实金额输入 + 币种符号前缀），表格用 `ColumnComponents::moneyColumn()`，前台强调金额用 `<x-sn-support::amount>`（只接受 `Money`）。

### Livewire 基础设施

- `Livewire\Base`：`getAuthUser()` 直接读站点认证身份（无需 trait）；**没有**事务助手。前端 Livewire 中的 Filament Action 在定义处显式 `->databaseTransaction()`；普通 Livewire 方法在入口调 `DB::transaction()`（前台没有 panel，不能用 Filament 的 `CanUseDatabaseTransactions`）。
- Traits：`HasContentType`、`HasAuth`（可 `:auth-user` 注入，trait 方法覆盖 Base 的读取，props 优先、站点兜底）、`CanPagination`（`snPaginate($query)` 返回 `Pagination`，视图用 `<x-sn-support::pagination :pagination="$pagination">` 包住列表、slot 里写行；scroll / manual / paginator）、`CanBeContained`、`HasCustomRoutes`（`$customRoutes['detail' => 'posts.show']` + `routeUrl()/routeName()`，调用方注入路由名）、`ScopedBySite`（`#[Locked]` 快照 + 站点派生 + 站点配置读取）。
- `ScopedBySite`：`#[Locked]` 快照 `partition` / `relatedPartition` + `site()` / `siteKey()` / `partition()` / `partitionOf($related)` / `getFrontendOption()`。组件不接收“站点”参数，站点只来自 `SiteContext`；Livewire 更新由持久化站点中间件恢复上下文，组件不再快照 `siteId` / `tenantId`。`snRoute()` **不在** `ScopedBySite`：只有 cms / shop 的页面级 `Livewire\Base` 提供，公共组件用 `HasCustomRoutes` 注入路由名。
- `HasScopedType`：类型容器解析（`Categoryable` / `Navigationable` 的底座）。宿主用 `typePartition()` 决定容器分区，默认组件自身 `partition()`；类型每请求只查一次、不进 Livewire 快照，`scopedType()` 断言容器与行同 site + partition 后再返回查询条件。
- 组件配置按模块 frontend 读取：`$this->getFrontendOption($path, $default, $owner = null)`（当前模块 frontend options > 模块 config options > `$default`）。`$owner` 三态：`null` = 组件所属模块（`getOwnerModule()` 经 `ModuleRegistry` 按命名空间反查）、`false` = 只认 frontend 值、字符串 = 指定模块。
- `HasColumns`（`Concerns\HasColumns`）提供响应式列配置，但 HTML 布局仍写在视图里。

### 面板小部件（Filament Widget）

- 面板的站点由 `ResolvePanelSiteContext` 中间件在请求进入时绑定（site = panel，frontend = null），并已注册为 Livewire 持久化中间件；Widget 可直接读 `site` 属性，未传时回退 `app(SiteContext::class)->requireSite()`；记录级数据仍用 `siteContext($partition)` / `forSite(...)`，租户由 `tenant()` 收口。
- 面板请求的模块归属读 `app(SiteContext::class)->panelModule()`（由当前 resource/page 配置推导，dashboard/auth 为 null）；需要可生成前台 URL 的入口读 `panelFrontend()`。两者都存在时，`frontend()` 仍然保持 `null`，不要用 panel 的模块替代前台语义。
- 写法：继承 `Filament\Widgets\Base`（已 use `ResolvesWidgetConfiguration`），或直接继承 `Filament\Widgets\Widget` 并自行 use；不要再从页面传 `siteId`，也不要在 Widget 中查 `SiteRegistry`。
- 宿主数据上下文（`site` / `moduleId` / `partition` / `relatedPartition`）由宿主在创建 Widget 时显式传入，Widget 通过 `ResolvesWidgetConfiguration` 的 `getSite()` / `getModuleId()` / `getPartition()` / `getRelatedPartition()` / `getDataSpace()` 读取；不要在 Widget 里静态查 resource 或从记录猜配置。Widget 的权限节点固定归属 Widget 自身模块与 `main` 分区（`AuthorizesPanelWidget` + `PermissionManager`），不随宿主的 `partition` 变化。
- 需要站点时读 `getSite()` 或上下文：`app(SiteContext::class)->site()` / `requireSite()`；上下文由面板中间件保证存在。

### 操作者与目标实体接口

偏好、收藏、购物车一类「谁对什么做了什么」的功能，统一用这两个接口取展示数据：

| 接口 | 角色 | 必实现方法 |
|---|---|---|
| `Contracts\HasSnIdentifiable` | 操作者（用户） | `getSnId()` / `getSnName()` / `getSnAvatarUrl()` / `getSnEmail()` |
| `Contracts\HasSnSubject` | 目标实体（内容） | `getSnSubjectId()` / `getSnSubjectTitle()` / `getSnSubjectDescription()` / `getSnSubjectCoverUrl()` |

- `Concerns\UserIdentifiable` 是 `HasSnIdentifiable` 的 Eloquent 默认实现（映射 id / name / avatar_url / email），用户模型直接 use。
- 内容实体的 `HasSnSubject` 没有默认 trait，实现类自行编写（只含固有展示数据，不含跳转链接）。身份模型要同时当主体时 use `Concerns\IdentifiableSubject`，它把身份自己的值转给主体契约。
- 跳转链接由调用方以 `href` prop 传入；panel 语境下未传时兜底 `FilamentModelHelper::getUrl()`。

### 多租户

- 中间件 `ResolveSiteContext`（别名 `sn-resolve-site-context`）已注册为全局 Livewire 持久中间件：一遍解析站点与租户（先站点，租户只在 `tenant` 模式的站点上解析）。后台的 `ResolvePanelSiteContext` 同样已注册为持久中间件，Livewire 更新时会恢复 panel 的 site / tenant。`tenant_model` 恒有值（默认 `Models\Team`），是否租户由**站点模式**（前台）或**面板 tenancy**（后台）决定，不由配置开关决定。
- 基础租户模型 `Models\Team`（`teams` 表：`name` / `avatar_url` / `slug` / `status` / `options`，实现 `HasAvatar` + `HasName`）；**推荐宿主继承后**把 `tenant_model` 指向子类，再补 `users()` 等业务关系。状态枚举 `Enums\TeamStatus`（`enabled` / `disabled`）。
- 辅助函数：`current_tenant()`（面板取 Filament 租户，前台取 `SiteContext::tenant()`，`?->getKey()` 取 id）/ `is_in_panel()` / `sn_route()`（仅对 `{tenant:slug}` 路由补参数；缺租户直接抛异常，非 slug 绑定也抛异常）。租户查询 scope：`scopeTenant()` 按当前上下文（站点模式 / 面板 tenancy）严格过滤，显式跨租户用 `allTenants()`，指定租户用 `forTenant($id)`。
- 站点设置仓库 `Tenant\Settings\Repositories\DatabaseSettingsRepository`（表 `sn_site_settings`）：行按站点 `site` + 租户（`team_id IS NULL` = 平台行），无站点上下文 fail-closed；宿主 `config/settings.php` 必须注册 `site_database` 仓库（support 启动期校验，缺失直接抛），`SettingsRepositoryGuard::assertRegistered()`。

### 站点认证（SiteContext）

身份解析收敛到站点上下文，组件不读 `request()->attributes`，也不判断 member/user 分叉：

- **配置**：站点 `options.auth.guard`（回落 `{pluginId}.options.auth.guard`，再兜底 `web`）/ `options.auth.user_type`（回落模块默认，再兜底 `user`）。站点级覆盖写 `options(['auth' => ['guard' => 'admin', 'user_type' => 'user']])`。
- **注册解析器**：`SiteContext::registerAuthUser('member', fn (Site $site, string $guard) => ...)`；每种类型由所属模块注册——user 包注册 `user`（guard 用户），member 包注册 `member`（guard 用户 → `Utils::getMemberModel()::findOrCreate`）。support 只提供注册表。
- **读取**：`getAuthUser()` 返回站点认证主体（`auth.user_type = member` 时是 Member，为 `user` 时是 User）；`getUser()` 始终返回 guard 用户模型；两者都每个请求解析一次（`getAuthUser()` 缓存，`set()` 换站点时失效）；`getGuard()` / `getAuthUserType()` / `option('auth.guard')`。
- **面板 / console** 没有站点：`getAuthUser()` / `getUser()` 返回 `null`，组件通过 `HasAuth` 的 props 接收用户；`this->getAuthUser()` 优先用显式 props，其次站点。
- 站点声明了未注册的 `user_type` 直接抛 `unknownAuthUser`（fail-closed，不静默当成未登录）。
- 中间件 `sn-ensure-user-active`（user 包）与 `sn-ensure-member-active`（member 包）只做「禁用 → 登出」，不解析身份、不写 request 属性。

### 前端 CSS（sn-*）

引入 `resources/css/index.css` 即可，其中：

- `tokens.css`：设计令牌，主题定制唯一入口；几何令牌按 `lg` 翻转，颜色令牌按 `.dark` 翻转。
- `utilities.css`：通用 `sn-*` 类（容器、徽章、按钮、文字、空态、骨架屏等）。
- 前台普通按钮用 `<x-sn-support::button variant="..." size="sm" :icon="...">`（薄封装 `.sn-btn`）；面板内按钮继续用 `x-filament::button`，需要确认/弹窗/表单的交互用 Filament Action。
- `content.css`：`sn-prose` 正文排版。
- 内容展示统一走 `x-sn-support::content` 与 `x-sn-support::collapse-content`（底层 `Features\Content\ContentRenderer` + `ContentSanitizer`，基于 `symfony/html-sanitizer`）：富文本和 Markdown 默认白名单过滤，纯文本转义并保留换行，`<pre><code>` 中的代码原样显示；仅明确可信的内容传 `:sanitize="false"`。调用方只传真实 `contentType` 与原始内容，由组件按类型决定渲染与外壳（Markdown / 富文本使用 `.fi-prose.sn-prose`）。
- `filament.css`：`sn-filament-*`，依赖 Filament 内部 DOM，**仅继承 support 的包可用**。

规则：

- 组合式用法：基础类（形状/尺寸）+ 修饰类（颜色/状态），如 `sn-badge sn-badge-sm sn-badge-danger`。
- 区块间距用 `sn-gap` / `sn-margin` / `sn-padded` 家族，卡片级不要写 `gap-4` / `p-4` 这类固定值。
- 页面骨架用 `sn-page` + `sn-content`；全宽色带内的 `container` 内容层必须加 `sn-page-x` 防贴边。
- `sn-container` 是**内容卡片容器**（自带背景/边框/阴影），不是通用布局 div。
- 状态类 `sn-hover` / `sn-link` / `sn-active` 挂在外层 `sn-container` 上才生效于子元素。
- 动态颜色用 `sn_badge_color()` / `sn_text_color()`（返回 `['class' => ..., 'style' => ...]`），不要手拼色值。

### Utils 与辅助函数速查

| 接口 | 用途 |
|---|---|
| `Utils::getConfig()` | 读 `sn.support` 配置 |
| `Utils::getModel($name, $throw = true)` | 读模型类名，`false` 时允许 null |
| `Utils::getContentModel()` / `getCompositionModel()` / `getPageModel()` / `getScheduledTaskModel()` | 各模型类名 |
| `Utils::getFilesystemDisk()` | 磁盘，回落到 Filament 默认盘 |
| `Utils::isTrashed($model)` | 模型是否启用软删且已软删 |
| `Utils::withTrashedRelations($relations)` | 预加载关联时包含软删记录的 `withTrashed()` 映射 |
| `sn_money()` | 金额服务 |
| `sn_route()` | 租户感知路由 |
| `generate_slug()` | 标题转 slug（空结果兜底随机串） |
| `text_highlight($text, $query)` | 关键词高亮（已转义，`<mark>` 包裹） |
| `sn_badge_color()` / `sn_text_color()` | 语义色 → class + style |
| `href_format()` | 生成 href / target / wire:navigate |
| `media_url()` / `media_urls()` / `media_path()` / `media_preload()` | 媒体 URL（默认无查询）、本地绝对路径、显式解析场景预热（来自 `wsmallnews/media`） |

### 命名空间速查

| 类别 | 命名空间 |
|---|---|
| 组件工厂 | `Wsmallnews\Support\Filament\{Forms,Filters,Actions,Tables}` |
| Resources | `Wsmallnews\Support\Filament\Resources\{ActivityLogs,Compositions,Pages,ScheduledTasks,Tags}` |
| 配置模式 | `Filament\Concerns\{CanBeConfigured,HasMediaFilter}` |
| 模型 / Casts / 枚举 | `Models\` / `Casts\` / `Enums\` |
| 数据与契约 | `Data\` / `Contracts\` |
| 通用 Traits | `Concerns\`（`UserIdentifiable`、`IdentifiableSubject`、`HasColumns`、`Install\`） |
| Livewire | `Livewire\Base`、`Livewire\Concerns\` |
| 功能注册表 | `Features\{Search,Sitemap,Feed,Seo,Composition,Money,Modules}` |
| 门面 | `Facades\{Search,Sitemap,Feed,Seo,CompositionRegistry,ScheduledTask,Support}` |
| 工具 | `Support\Utils`、`Helpers\FilamentModelHelper` |

### 常见错误

- 用工厂方法后又手动 `->disk()` / `->visibility()` —— 重复且会被配置覆盖。
- 用 `where('site', ...)` 手拼站点条件 —— 用 `siteContext($partition)` / `forSite($site, $partition)`（同时带租户规则）。
- `Utils` 全部是静态方法，不要 `new Utils`。
- `Utils::getModel()` 默认抛异常，可选模型要传 `false`。
- 覆盖 `ActivityLogs\BaseResource::getEloquentQuery()` —— 除非清楚 causer 上的租户全局作用域逻辑。
- 表格里 `reorderable()` 与 `defaultSort()` 方向不一致 —— 拖拽后顺序颠倒。
