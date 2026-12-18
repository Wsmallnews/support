# 注册表共同约定

> 所有按站点注册的功能（Feed / Search / Sitemap / UserConfig / Seo / Sidebar）共用同一套存储与读取规则。

## 1. 它是什么，为什么这样设计

**是什么**：注册表是模块功能的公共存储层——各模块把配置和条目注册进来，渲染 / 查询时按站点读取。

**为什么按站点分区**：同一套代码要在多个站点间隔离数据；如果保留站点级兜底，"站点没配置"和"站点明确配置为空"就无法区分，容易串数据。所以写入必须带 `Site`，读取只认当前站点。

**为什么存储仍是 `module => siteId`**：注册代码永远按模块写——一个 `SiteService` 属于一个模块，内部遍历该模块的所有站点；配置根也是模块（`sn-cms.options.*`）。更重要的是，一个站点可以同时挂 cms 和 shop 两个 frontend，模块是唯一能区分"这份数据属于谁"的维度。

**读取必须同时带 `module` 和 `Site`**：模块在前且必填，例如 `Feed::getFeeds($module, $site)`。注册表不会从站点、preferred frontend 或"本站只注册了一个模块"去反推模块——那等于重新引入猜 pluginId，站点一挂第二个 frontend 就会读错。调用处不知道模块时，应由知道归属的代码显式传入（模板里通常是 `app(CmsPlugin::class)->getId()`）。

## 2. 存储形态

```php
$configs = [                          // 模块选项
    'sn-cms' => [                     // 模块 id（注册站点所属插件）
        'sn-cms:main' => ['feed' => ['limit' => 50]],
        'sn-cms:campaign' => ['feed' => ['limit' => 20]],
    ],
    'sn-shop' => [
        'sn-shop:main' => ['...' => '...'],
    ],
];

$items = [                            // 模块条目（feed / source / menu）
    'sn-cms' => [
        'sn-cms:main' => [/* posts feed */],
        'sn-cms:campaign' => [/* campaign 的 posts feed */],
    ],
];
```

没有模块级兜底，也没有 `configGlobal()`。站点没注册某个模块，就是没有。

> `module` 是模块 id，不是 Filament plugin id。两者通常同名（cms 用 `CmsPlugin::getId()`），但 `sn-support` 就没有 plugin；`Module::$plugin` 本身是可空的。注册表只按 `module` 字符串分区，不再拿 `$site->pluginId` 做归属断言。

## 3. 写入

签名统一为 `config(string $module, array $config, Site $site)`、`register/registers(..., Site $site)`：

- `Site` 必填，不能依赖当前上下文；
- `$module` 必填，决定数据写入哪个模块分区；同一站点可被多个模块分别注册，互不覆盖；
- 同一模块对同一站点重复 `config()` 是浅合并，后写覆盖；
- `registers()` 就是逐个 `register()` 的语法糖：追加 + 同名覆盖（Feed 的 key 是流名、条目是数组；Sitemap 是列表；Search 的条目是 `SearchSource` 实例）；空数组表示不注册任何条目，等价于本站没有该模块的条目。

| 注册表 | 分区维度 | 原因 |
|---|---|---|
| Feed | `module + site` | 占用 `{prefix}/feed/{name}`，同一站点可能有多套流 |
| Sitemap | `module + site` | 同一站点可能由多个 frontend 各出一份来源 |
| Search | `module + site` | 同一站点可能有多套搜索空间与结果页 |
| UserConfig | `module + site` | 认证 guard / 双因素 / 跳转地址按模块 + 站点派生 |
| Seo | `module + site` | 还接受页面级 `init($module)`，页面可属于非站点所属模块 |
| Sidebar | `module + site` | 菜单是站点 + 模块的组合资产 |

## 4. 读取

Feed / Search / Sitemap 的读入口**先传 `module`、再传 `Site`**，例如 `Search::search($module, $site, $query)`、`Sitemap::getSources($module, $site)`。组件与控制器用 `SiteContext::requireSite()` 或路由默认值取得站点，模块则来自调用处（组件属性、路由默认值 `*_module`、或 `app(CmsPlugin::class)->getId()`），注册表内部不做任何推导。

选项类读取走统一的 `resolveConfig(string $module, Site $site, string $key, $default = null)`：**模块声明（扩展包把站点 `options` 的对应节整节透传进 `config()`）> `sn-support.*` 全局配置 > 默认值**。Feed / Search / Sitemap 各有一份，语义一致；扩展包新增行为参数时不需要自己拼覆盖链。

例外是 `UserConfig::getConfig()`：它接受 `string $module` + `?Site`——模块必填，用于分清同一站点上 cms / shop 各自的 guard 与 URL；无站点上下文时只用 `sn-user.*` 兜底配置（模型加密器、面板等调用方拿不到站点），**绝不跨站点借用数据**。

## 5. 注册时机

每个模块把自己的注册逻辑写成 `SiteService`：

```php
final class RegisterSiteFeed extends SiteService
{
    public function register(Site $site): void { /* Feed::config(..., $site) */ }

    public function finish(): void { /* 所有站点注册完后执行一次 */ }
}
```

`SiteServicePipeline` 外层循环站点、内层循环服务，`finish()` 只跑一次。站点服务在注册期已持有 `$site`，直接读 `$site->getFrontendOption()` / `$site->route($module, $routeName)`，**不要**为了读配置去 `SiteContext::run()`。

## 6. 各注册表的属性

| 注册表 | 属性 | 形态 |
|---|---|---|
| `FeedRegistry` | `$configs` | module => siteId => options |
| | `$feeds` | module => siteId => name => definition |
| | `$feedRouteNames` | module => siteId => routeName |
| `SearchRegistry` | `$configs` | module => siteId => options |
| | `$sources` | module => siteId => Collection<SearchSource> |
| `SitemapRegistry` | `$configs` | module => siteId => options |
| | `$sources` | module => siteId => list<source> |
| | `$robotsRules` | module => rules（模块级，robots.txt 是全局文件） |
| `UserConfig` | `$configs` | module => siteId => array\|Closure |
| `Seo` | `$configs` | module => siteId => array\|Closure |
| `SidebarMenuRegistry` | `$siteMenus` | module => siteId => Collection<menu> |

## 7. 缓存

带缓存的注册表（Feed / Sitemap）cache key 都包含 `tenant + siteId + host + module`（Feed 另加 feed 名），避免跨租户/站点污染；内容变更后调 `Sitemap::flush($module, $site)` / `Feed::flush()`。

## 8. 站点路由扩展（SiteRouteRegistry）

宿主往站点的前台路由组里追加页面时用 `SiteRoutes`（`Support\Features\Site\SiteRouteRegistry`）：

```php
SiteRoutes::extend('sn-cms', CmsFrontendRoutes::SLOT_AUTH, function (Site $site): void {
    Route::get('aaa/my-posts', AaaMyPostsPage::class)->name('aaa.my-posts');
});
```

- **槽位由模块定义**，support 只按 `module + slot` 存回调，不校验取值：cms 定义 `SLOT_PUBLIC` / `SLOT_GUEST` / `SLOT_AUTH`，shop 定义自己的；
- `apply($module, $site, $slot)` 由拥有路由组的模块在对应 group 内调用，因此 prefix / domain / middleware / 路由名前缀全部继承；
- 回调**每个站点执行一次**，参数是当前 `Site`；
- `extend()` 在 `ModuleRegistry` 之外会立即抛异常，避免拼错模块 id 静默失效；
- `flush()` 只用于测试清理。
