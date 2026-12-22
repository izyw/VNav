<?php
/**
 * 更新日志的数据源。
 *
 * 为什么放在 PHP 里而不是读 CHANGELOG.md：
 *   ① md 还得自己解析，比直接写数组脆；
 *   ② 交付包里不一定带 md，带了也可能被用户删掉；
 *   ③ 后台要展示的是「面向使用者」的解释，不是 git 提交记录。
 *
 * items 里的字符串允许少量 HTML（<code> <strong> <kbd>），
 * 渲染时直接输出不转义 —— 所以这里的内容必须全部由维护者手写，
 * 绝不能把用户输入拼进来。
 */
declare(strict_types=1);
if (!defined('HP_ROOT')) { http_response_code(404); exit; } // 入口守卫：与 .htaccess 的 404 保持一致，直接访问不暴露路径存在

/**
 * @return array<int, array{ver:string, date:string, lead:string, sections:array<int, array{title:string, items:array<int,string>}>}>
 */
function hp_changelog(): array
{
    /* 英文界面：当前版本给完整的英文说明，更早的版本只留版本号与日期 ——
       那些条目写的是逐版的中文修订细节，逐句机翻成英文反而更难读。
       等英文用户多起来，再一版一版往上补。 */
    if (function_exists('hp_lang') && hp_lang() === 'en') {
        return hp_changelog_en();
    }

    /* V1.0.0 起，这里只放「这一版是什么」。之前的内部迭代记录已全部清空 ——
       对外只有一个起点，用户打开更新日志应该看到产品说明，而不是一串
       自己没参与过的修订历史。以后每发一版，在最前面加一条即可。 */
    return [
        [
            'ver'  => 'V1.2.12',
            'date' => '2026-12-23',
            'lead' => '这一版把项目协议从 MIT 换成 MITNC-1.0（MIT + NO CLAUDE）：对 Anthropic, PBC 及其关联方以外的所有使用者，仍按 MIT 风格授权使用、修改与再分发；Anthropic 及其关联方被明确排除在外。侧栏页脚的协议名同步更新。',
            'sections' => [
                [
                    'title' => '协议变更',
                    'items' => [
                        '<code>LICENSE</code> 由 MIT 换为 <strong>MIT + NO CLAUDE License (MITNC-1.0)</strong>：保留 MIT 式的使用、修改、合并、发布、分发、再许可与销售授权；<strong>Anthropic, PBC 及其关联方</strong>不在授权范围内，所有权利予以保留（含文本与数据挖掘退出声明，协议第 2 条）。',
                        '侧栏页脚的协议名改为 <code>MITNC-1.0</code>，仍链到根目录 <code>LICENSE</code> 全文。',
                        '中英文 README、设计说明与预置数据注释里的协议表述同步更新。',
                    ],
                ],
                [
                    'title' => '怎么升级',
                    'items' => [
                        '下载本版，覆盖同名文件。不要覆盖 <code>inc/config.php</code> 与 <code>data/</code>。',
                        '升级后按一次 <kbd>Ctrl</kbd> + <kbd>F5</kbd>，让浏览器丢掉旧的 JS/CSS 缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.11',
            'date' => '2026-12-21',
            'lead' => '这一版修掉了后台抓取 ICO 图标时两处解码缺陷 —— 多帧 ICO 会错选小帧、24bpp 帧解不出来 —— 让「一键补抓」重新覆盖贴吧、松松网这类站点；同时把首页最后 6 个指向第三方域名的 favicon 收进本地，页面打开时不再跨域请求它们。',
            'sections' => [
                [
                    'title' => '修复 ICO 图标抓取',
                    'items' => [
                        '<strong>多帧 ICO 选错帧</strong>：目录项里的宽高原先读错了偏移，几帧的尺寸都被算成一样大，结果挑中第一帧（常常是 16×16、8bpp 调色板的小图）解码失败。现在按目录项真实宽高取面积最大的一帧，不支持的位深就自动换下一帧重试。贴吧的 favicon 就是这种情况。',
                        '<strong>24bpp 帧解不出来</strong>：以前只认 32bpp 位图帧与 PNG 压缩帧，松松网这类只有 24bpp 帧的 ICO 会直接失败。现在补上 24bpp（BGR、行尾 4 字节对齐）的解码，并按不透明处理。',
                        '抓帧时顺带加了截断校验，头损坏或数据不全的 ICO 不会再逐像素越界。',
                    ],
                ],
                [
                    'title' => '外链图标本地化',
                    'items' => [
                        '抖音、百度贴吧、酷安、小红书、itdog、松松网的 favicon 原先直接引用对方站点，现在统一抓取并转成 96×96 WebP 存在本地 <code>data/icons/</code>，首页 <code>&lt;img&gt;</code> 不再出现跨域请求，也不再受对方 302 跳转拖慢。',
                    ],
                ],
                [
                    'title' => '怎么升级',
                    'items' => [
                        '下载本版，覆盖同名文件。不要覆盖 <code>inc/config.php</code> 与 <code>data/</code>。',
                        '升级后按一次 <kbd>Ctrl</kbd> + <kbd>F5</kbd>，让浏览器丢掉旧的 JS/CSS 缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.10',
            'date' => '2026-12-21',
            'lead' => '这一版给后台的「系统升级」页补上了真正的在线升级：直接检查 GitHub 上的最新正式版、一键升级、可关的自动检测开关，以及「以后再说」。顺手把整组隐藏的滑块按钮换成了和链接管理同款的睁眼/划线眼，还修了英文界面后台脚本报错的老毛病。',
            'sections' => [
                [
                    'title' => '在线升级',
                    'items' => [
                        '<strong>后台「系统升级」页</strong>新增「检测新版本」按钮：向 GitHub 查一次 <code>izyw/VNav</code> 的最新正式版；发现新版本会列出更新说明，并给出<strong>立即升级</strong>与<strong>以后再说</strong>两个选择。',
                        '<strong>自动检测新版本</strong>滑块开关：打开时进入系统升级页会联网查一次版本号（只读不下载），关掉后只有手动点「检测新版本」才会联网。',
                        '<strong>在线升级</strong>：从 GitHub 下载正式发布包的 zip，自动校验版本号与目录结构后，按上传升级包同一套流程覆盖程序文件 —— 不动 <code>inc/config.php</code> 与 <code>data/</code>，升级前照样自动留一份快照；升级完成后页面自动刷新。',
                    ],
                ],
                [
                    'title' => '整组隐藏按钮改为眼睛',
                    'items' => [
                        '后台「分组」管理页每个分组行的隐藏按钮、以及主页左侧分组栏编辑态的隐藏按钮，都由<strong>滑块</strong>换成与链接管理同款的<strong>睁眼/划线眼</strong>按钮：睁眼=访客可见，划线闭眼=访客不可见（强调色高亮）。滑块样式容易让人看不懂它管什么，眼睛一眼就认得。',
                        '编辑态已有划线眼直接表达隐藏状态，侧栏里原先的隐藏角标会自动收起，避免多出一只眼。',
                    ],
                ],
                [
                    'title' => '后台侧栏顺序',
                    'items' => [
                        '左侧导航把「模式切换」挪到了「使用说明」下面（最底部），「系统升级」与「更新日志」现在相邻。',
                    ],
                ],
                [
                    'title' => '修复',
                    'items' => [
                        '英文界面下后台脚本此前因词典里有两条译文带真实换行、把 JS 字符串截断而整体失效；现已修掉，英文后台与前台脚本均通过语法校验。',
                    ],
                ],
                [
                    'title' => '怎么升级',
                    'items' => [
                        '下载本版，覆盖同名文件。不要覆盖 <code>inc/config.php</code> 与 <code>data/</code>。',
                        '升级后按一次 <kbd>Ctrl</kbd> + <kbd>F5</kbd>，让浏览器丢掉旧的 JS/CSS 缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.9',
            'date' => '2026-12-20',
            'lead' => '这一版新增「整分组隐藏」：一整组不想让访客看到，拨一下滑块就够，组内链接跟着一起藏。同时把首页图标首次加载慢的问题从根上修了——雪碧图瘦身六成并提前预加载，首页 HTML 也真正走上了 Brotli。',
            'sections' => [
                [
                    'title' => '整分组隐藏',
                    'items' => [
                        '<strong>主页侧栏</strong>：进入编辑模式后，每个分组旁多出一个<strong>滑块开关</strong>。打开后整组连同组内全部链接对未登录访客不可见；登录后它照常显示，但带划线眼睛角标和虚线框，一眼看出哪组是藏着的。',
                        '新建分组或双击分组名改名的浮层里也能直接设隐藏 —— 新建时就能藏，改名时顺手切换，一次保存生效。',
                        '<strong>后台「链接」管理页</strong>的分组行同样加了滑块，一键隐藏或公开；处于隐藏状态的分组用虚线框标出。',
                        '隐藏分组开关与隐藏链接一样只在单人模式下出现；多人模式各人的数据本来就相互隔离。数据库升级时自动补上新字段，不用手动操作。',
                    ],
                ],
                [
                    'title' => '图标加载提速',
                    'items' => [
                        '图标合并图（雪碧图）重做为 v2：单格从 96px 缩到 48px、WebP 质量按显示尺寸重定，文件体积 <strong>175 KB → 67 KB</strong>，比原先 74 个图标文件加起来还小；同时用 <code>&lt;link rel="preload"&gt;</code> 提前与样式并行拉取，不再等样式表解析完才发现它。',
                        '首页 HTML 在支持 Brotli 的服务器上<strong>改由服务器压缩</strong>：此前 PHP 见到 gzip 就自己先压成 gzip，服务器的 Brotli 只能跳过；现在只做 HTML 压缩空白，把压缩交给服务器，老环境行为不变。',
                    ],
                ],
                [
                    'title' => '怎么升级',
                    'items' => [
                        '下载本版，覆盖同名文件。不要覆盖 <code>inc/config.php</code> 与 <code>data/</code>。',
                        '升级后按一次 <kbd>Ctrl</kbd> + <kbd>F5</kbd>，让浏览器丢掉旧的 JS/CSS 缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.8',
            'date' => '2026-12-06',
            'lead' => '这一版专治「看着别扭」：访问明细的筛选重排成先挑异常、再按维度缩小；后台挤在一起的面板拉开了间距；卡片的悬停效果换成极简描边加同源组色微光，干净不脏。',
            'sections' => [
                [
                    'title' => '访问明细筛选重排',
                    'items' => [
                        '主筛选收成<strong>全部 / 可疑 / 正常</strong>三态，想挑脚本和爬虫的访问点一下「可疑」就出来。来源类型保留为下拉，不再占五个显眼按钮。',
                        '地区、浏览器、系统、设备、来源都改成<strong>下拉点选</strong>，选项从库里真实出现过的值生成 —— 地区直接显示「中国 / 美国」，不用再手填国家码。',
                        '关键词框收窄为 IP / UA / 域名 / 城市这类精确查找；所有条件可叠加，翻页不丢。',
                    ],
                ],
                [
                    'title' => '显示修正',
                    'items' => [
                        '统计分析里两组双栏面板之间、以及到「访问明细」之间原先贴死在一起（间距 0），现在统一为 18px，和其它面板一致。其它模块体检过，间距正常。',
                    ],
                ],
                [
                    'title' => '卡片悬停效果',
                    'items' => [
                        '鼠标移到链接卡片上，轮廓改为<strong>极简描边</strong>：不再抬升，描边加深到能读出分组色，投影收成一层极浅接触影。',
                        '卡片内部原先那层中性灰换成<strong>同源的极淡组色微光</strong> —— 和描边用同一套分组色，亮暗各一档，淡而不脏。图标放大保留。',
                    ],
                ],
                [
                    'title' => '怎么升级',
                    'items' => [
                        '下载本版，覆盖同名文件。不要覆盖 <code>inc/config.php</code> 与 <code>data/</code>。',
                        '升级后按一次 <kbd>Ctrl</kbd> + <kbd>F5</kbd>，让浏览器丢掉旧的 JS/CSS 缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.7',
            'date' => '2026-12-06',
            'lead' => '这一版把两处主动权交到你手上：搜索下拉候选词可以关掉了，访问明细也能按来源和关键词筛了 —— 满屏探测请求时，一键就能挑出真正想看的。',
            'sections' => [
                [
                    'title' => '搜索候选词开关',
                    'items' => [
                        '后台「外观偏好 → 行为」新增<strong>搜索候选词推荐</strong>开关，默认开启，和以前一样。',
                        '打字时下拉会显示搜索引擎给的候选词，代价是随输入发请求。介意这点开销就关掉 —— 关掉后不再发请求、不弹下拉，打字和回车搜索照常。',
                    ],
                ],
                [
                    'title' => '访问明细筛选',
                    'items' => [
                        '统计分析里的「访问明细」不再是一整本流水账。顶部多了<strong>可疑 / 直接 / 搜索 / 社交 / 外链 / 站内</strong>快捷筛选，还有一个关键词框，可按 IP、UA、来源域名、地区搜。',
                        '「可疑」一键挑出脚本和爬虫的访问（curl、python、Go-http-client 等）。这类记录的环境列现在直接显示 UA 原文，不再是一句看不懂的「其他 / 其他」。',
                        '筛选条件会跟着翻页保留；顶部显示「筛出 N / 共 M 条」，点「清除」回到全部。',
                    ],
                ],
                [
                    'title' => '怎么升级',
                    'items' => [
                        '下载本版，覆盖同名文件。不要覆盖 <code>inc/config.php</code> 与 <code>data/</code>。',
                        '升级后按一次 <kbd>Ctrl</kbd> + <kbd>F5</kbd>，让浏览器丢掉旧的 JS/CSS 缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.6',
            'date' => '2026-12-05',
            'lead' => '这一版把「一批网址入库」做顺了：主页快速添加多了批量粘贴，一次贴多行，逐条改名称、分组和隐藏；主页勾选卡片后也能直接隐藏或取消隐藏，不用再跑后台。',
            'sections' => [
                [
                    'title' => '批量粘贴',
                    'items' => [
                        '「快速添加」浮层顶部多了<strong>单条 / 批量粘贴</strong>两个标签。批量模式下按一行一个网址粘贴，也可以直接按 <kbd>Ctrl</kbd>+<kbd>V</kbd>——剪贴板里有多行网址时会自动进入批量模式。',
                        '粘贴后立刻列出识别结果：<strong>无效网址、库里已有的、本批重复的都会标灰写明原因并跳过</strong>，不会中断整批。一次最多 100 条。',
                        '每一条的名称、分组、隐藏都能单独改；不改的就跟着下方的共用分组与隐藏设置走。同一批里分属几个分组的网址不用再导完逐条返工。',
                        '批量入库时不逐条等服务器抓网页信息（那样几十条要等好几分钟），先用域名当名称存进去；要补标题、描述和图标时，用链接管理页已有的「一键刷新」。',
                    ],
                ],
                [
                    'title' => '主页批量操作',
                    'items' => [
                        '勾选卡片后的底部批量条新增<strong>隐藏 / 取消隐藏</strong>两个按钮。此前这两个动作只有后台链接管理页才有，在主页勾选一批想藏几条得来回跑一趟。',
                        '隐藏只对登录用户可见；游客看到的页面里本来就不含隐藏链接，所以这两个按钮不会显示给游客。',
                    ],
                ],
                [
                    'title' => '怎么升级',
                    'items' => [
                        '下载本版，覆盖同名文件。不要覆盖 <code>inc/config.php</code> 与 <code>data/</code>。',
                        '升级后按一次 <kbd>Ctrl</kbd> + <kbd>F5</kbd>，让浏览器丢掉旧的 JS/CSS 缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.5',
            'date' => '2026-12-04',
            'lead' => '这一版让程序能直接交给英文用户：安装时选中文或 English，选完整个站——主页、登录页、后台十个面板——就是那一种语言，源码还是同一份。顺带把暗底皮肤里过亮的卡片压暗了一档。',
            'sections' => [
                [
                    'title' => '中英双语',
                    'items' => [
                        '安装向导顶部可选界面语言，默认中文，第二项 English。选中哪一项，整站就用哪一种，之后没有第二个开关。',
                        '覆盖主页、登录页与后台全部十个面板，包括提示语、对话框、按钮与表单校验文字。',
                        '你的数据不会被翻译：书签标题、描述、分组名、图标名按你自己写的显示，中英两种界面下都是原样。',
                        '源码仍然只有一份中文。英文由 <code>inc/lang/en.php</code> 的一张词典在输出时替换，改中文文案时英文跟着变，不会出现「改了中文忘了英文」的分叉。',
                        '后台「外观偏好 → 界面语言」可随时改，改完整个站一起变。',
                        'README 增加英文版（<code>README.en.md</code>），仓库首页可一键切换。',
                    ],
                ],
                [
                    'title' => '外观',
                    'items' => [
                        '暗底皮肤（Atlas 暗色与工作台暗色）把卡片标题和图标的亮度压低一档，满屏卡片不再成片发光；侧栏亮度保持不变。',
                    ],
                ],
                [
                    'title' => '怎么升级',
                    'items' => [
                        '下载本版，覆盖同名文件。不要覆盖 <code>inc/config.php</code> 与 <code>data/</code>。',
                        '升级后按一次 <kbd>Ctrl</kbd> + <kbd>F5</kbd>，让浏览器丢掉旧的 JS/CSS 缓存。',
                        '从 V1.2.4 及更早版本升上来，默认仍是中文，不用做任何事；想换成英文，到后台「外观偏好」里改。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.4',
            'date' => '2026-12-02',
            'lead' => '这一版把外观收得更舒服：工作台皮肤不再刺眼、卡片和 Atlas 一样高，搜索按钮换成回车折箭头；「跟随系统」改成能搭配任意皮肤的勾选项，后台链接管理的眼睛按钮让隐私状态一眼可见。',
            'sections' => [
                [
                    'title' => '主页',
                    'items' => [
                        '搜索框右侧按钮从向右箭头改成<strong>回车折箭头</strong>（先下后左），横向加长、折角收小，更像敲击回车的动作。',
                        '「跟随系统」不再是单独一套皮肤，而是<strong>皮肤菜单底部的勾选项</strong>，可以和 Atlas 或工作台任意一套明暗皮肤搭配。系统明暗变化时，在你选的那套皮肤对应的亮/暗版之间自动切换；取消勾选就回到你手动选的那套。',
                    ],
                ],
                [
                    'title' => '工作台皮肤',
                    'items' => [
                        '亮色配色整体降了一档明度，页面底色、侧栏、卡片改成了柔和的浅灰，长时间盯着不再刺眼，层次关系保持不变。',
                        '链接卡片高度和 Atlas 对齐到 <strong>84px</strong>，标题与描述单行省略；侧栏的收起按钮改成与「分组」同行的淡灰双左箭头，不再掉行。',
                    ],
                ],
                [
                    'title' => '后台',
                    'items' => [
                        '链接管理右侧一列的点击数徽章改成定宽，个位、两位数行严格对齐，不再把可见性开关带歪。',
                        '可见性滑块换成<strong>眼睛图标按钮</strong>：睁眼是公开、划线闭眼是仅自己可见，点一下即切换，热区和提示文案同步更新。',
                    ],
                ],
                [
                    'title' => '安装与文档',
                    'items' => [
                        '新增预置分组<strong>论坛</strong>，默认库更新为 11 个分组、73 条站点。',
                        '部署说明补齐服务器层可选加速：HTTP/2、HTTP/3、OCSP Stapling 与静态资源长缓存；并注明 <code>reuseport</code> 全站只能写一次，避免面板开关与手动配置重复导致 nginx 加载失败。',
                    ],
                ],
                [
                    'title' => '升级方法',
                    'items' => [
                        '下载本版安装包，覆盖原目录下的同名文件即可；<code>inc/config.php</code> 与 <code>data/</code> 不要覆盖。',
                        '升级完按 <kbd>Ctrl</kbd> + <kbd>F5</kbd> 强刷一次，让浏览器丢掉旧的 JS/CSS 缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.3',
            'date' => '2026-11-21',
            'lead' => '这一版把「分组顺序」彻底统一成一处真源，后台链接管理更好翻、刷新更快，快速添加与编辑补齐成同一套；顺手修好内网地址收藏不了的问题。',
            'sections' => [
                [
                    'title' => '修复',
                    'items' => [
                        '<strong>内网地址终于能加了</strong>：<code>10.10.10.10:1081</code> 这类私有 IP、无点主机名（NAS / 路由器后台）不再报「网址格式不正确」。原先在保存格式校验里做了 SSRF 拦截，收藏一条链接根本不会让服务器去访问它，属于拦错了地方；真正的防护仍在抓取时逐跳执行，收藏与访问两件事分开了。',
                    ],
                ],
                [
                    'title' => '主页',
                    'items' => [
                        '在前台编辑态拖动分组排好序后，<strong>编辑链接浮层里的分组下拉框立刻跟着重排</strong>，不用刷新页面。',
                        '链接卡片悬停时左上角的淡蓝渐变改成<strong>中性灰</strong>，明暗皮肤下都是灰调，也不再随你换的强调色变色。',
                        '<strong>快速添加与编辑链接对齐了</strong>：<kbd>Ctrl</kbd>+<kbd>V</kbd> 弹出的窗口现在同样有描述框和抓取按钮，自动识别与手动抓取都会把名称、图标、描述一起填好。',
                        '网址框里那枚按钮从「抓取信息」改名为<strong>抓取名称/图标/描述</strong>，点之前就知道它会填什么。',
                    ],
                ],
                [
                    'title' => '后台',
                    'items' => [
                        '分组顺序现在全局一致：前台侧栏的排序同步到链接管理的分组区块、分组管理，以及编辑/粘贴浮层的下拉框，不再出现「一处排好了另一处还是老顺序」。',
                        '链接管理里每个分组都能<strong>单独展开 / 收回</strong>，默认全展开；分组多了以后右侧多了一条<strong>快速导航</strong>，点一下直达、滚动时自动高亮当前分组。',
                        '<strong>一键刷新提速</strong>：「直补缺失」会整条跳过三样都已齐全的链接，也不再为已有本地图标的条目重复下载字节；相同的图标地址只下一份。刷新完成后的整页重载延时从 900ms 缩到 200ms。',
                        '「数据备份与导出」「重新安装」「图标缓存」「部署提醒」四张卡片从<strong>安全控制</strong>移到<strong>系统升级</strong>——它们本来就是装 / 升 / 恢复这一组事，和改密码放在一起并不合适。',
                    ],
                ],
                [
                    'title' => '升级方法',
                    'items' => [
                        '下载本版安装包，覆盖原目录下的同名文件即可；<code>inc/config.php</code> 与 <code>data/</code> 不要覆盖。',
                        '升级完按 <kbd>Ctrl</kbd> + <kbd>F5</kbd> 强刷一次，让浏览器丢掉旧的 JS/CSS 缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.2',
            'date' => '2026-11-18',
            'lead' => '这一版没有新功能，全是在打磨「用起来别扭」的地方：搜索框右侧不再有两种宽度的东西来回跳，后台几处错位与占地方的控件一并收拾，站点终于能换自己的图标了。',
            'sections' => [
                [
                    'title' => '主页',
                    'items' => [
                        '搜索框右侧那枚按钮，<kbd>Ctrl</kbd>+<kbd>K</kbd> 提示与箭头原来是两个宽度不同的东西在同一位置互换，打字时会有一撕裂感。现在两种状态同尺寸、只换底色与图标，框不抖。',
                        '候选词几乎即时出现：第一行永远是你刚输入的内容，输入过的直接取本地缓存；用拼音输入法打字母阶段就会给出中文候选，不必等汉字上屏。',
                        '点卡片「编辑」，<strong>抓取信息</strong>按钮嵌进了「网址」输入框右侧，不再压住输入框。',
                        '侧栏底部的版权行改成惯例写法：<code>© 2026 作者 · 版本号</code> 一行，协议与项目主页压淡放到第二行，高度从 73px 降到 53px。',
                    ],
                ],
                [
                    'title' => '后台',
                    'items' => [
                        '安全控制·访问控制里，几行规则的列宽会随内容长短漂移、看着错位；现在四列定宽，行与行严格对齐。',
                        '统计分析新增时间段筛选：今天 / 7 天 / 30 天 / 90 天 / 一年，或自己填起止日期（跨度上限一年，起止填反了自动交换，翻页不丢区间）。',
                        '统计明细右上角加了「清理 90 天前」与「清空全部统计」，日志不会再无限堆着。',
                        '分组图标从 15 个扩到 <strong>51 个</strong>；也可以直接贴一个图标地址，服务端下载后存到本站，前台不再回源。',
                        '链接管理顶部的「一键刷新名称、描述与图标」默认收起成一行：只留名称与「缺图标 / 缺描述」两个数字，点右侧「展开」才看到按钮与说明。',
                        '外观偏好里的「文字」卡片改名<strong>基本信息</strong>，并新增站点图标：可以上传，也可以贴外链，两种都会下载并转存到本站。位图自动裁成透明底方图，横版 logo 等比缩进、不裁边；换图立即生效于首页左上角、后台侧栏、登录页与浏览器标签页。',
                    ],
                ],
                [
                    'title' => '升级方法',
                    'items' => [
                        '下载本版安装包，覆盖原目录下的同名文件即可；<code>inc/config.php</code> 与 <code>data/</code> 不要覆盖。',
                        '升级完刷新一次首页（<kbd>Ctrl</kbd> + <kbd>F5</kbd>），让浏览器丢掉旧缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.1',
            'date' => '2026-11-18',
            'lead' => '首页搜索框这一版才算真能用：有按钮可点、各引擎都跳到结果页、输入时给候选词，Ctrl K 和按钮收成一个。之前百度跳空白页的根源不是网络，是安全策略把表单提交拦掉了。',
            'sections' => [
                [
                    'title' => '搜索框修好了',
                    'items' => [
                        '补上了能点的搜索按钮，不用非得按回车。',
                        '参数名跟着引擎走：百度用 <code>wd</code>、搜狗用 <code>query</code>、其余用 <code>q</code>。之前全部按 <code>q</code> 发出去，百度不认，落在一个空白页上。',
                        '跳转改成页面自己打开新标签。原先那张跨站表单会被内容安全策略直接丢弃——新标签开了、地址也对，就是不出结果，非得手动刷新一次。',
                        '输入关键词会出现候选词下拉，方向键选择、回车确认、<kbd>Esc</kbd> 收起。取词由服务端代取并缓存，不向搜索引擎多要一次请求。',
                        '搜索框从胶囊改成方形圆角。右侧那枚按钮平时是一枚写着 <kbd>Ctrl</kbd>+<kbd>K</kbd> 的浅色胶囊（点一下也能搜），光标进入输入框就收成实心主题色箭头；高度始终不变，只有宽度在变，框不会抖。',
                        '输入框右侧的空白收紧，左侧原来那颗装饰用的放大镜也去掉了。',
                    ],
                ],
                [
                    'title' => '其它变动',
                    'items' => [
                        '内容安全策略放行了六家搜索引擎的域名，关掉 JS 时表单提交这条退路仍然可用。',
                        '候选词接口带频率限制（每分钟 40 次）与十分钟缓存，不额外给站点添负担。',
                    ],
                ],
                [
                    'title' => '升级方法',
                    'items' => [
                        '下载本版安装包，覆盖原目录下的同名文件即可；<code>inc/config.php</code> 与 <code>data/</code> 不要覆盖。',
                        '升级完刷新一次首页（<kbd>Ctrl</kbd> + <kbd>F5</kbd>），让浏览器丢掉旧缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.0',
            'date' => '2026-11-18',
            'lead' => '首页顶部那段冒出来的代码文本修掉了。根源是一句写在脚本注释里的结束标签——浏览器见到它就提前收尾，后面的脚本于是全变成页面正文。',
            'sections' => [
                [
                    'title' => '首页不再露代码',
                    'items' => [
                        '现象：打开首页，最上面是一大段代码文本，中文还夹着缺字、串行。它不是被黑，也不是字符编码坏了。',
                        '原因：服务端往页面里塞默认库数据时，内联脚本的注释里写出了脚本的结束标签。浏览器先按 HTML 扫一遍脚本内容，遇到它就当场结束这一段，剩下的脚本全部当成文字画在页面上；里面的尖括号又被当成标签开头，把中间的字吃掉，看起来就像乱码。',
                        '修法：注释里不再写出那个字面量；数据注入的 JSON 编码也补齐了尖括号与引号的转义，往后标题里出现同类字符同样安全。',
                    ],
                ],
                [
                    'title' => '一并带上的安全加固',
                    'items' => [
                        '修掉单人模式下普通访客可越权改数据的口子。',
                        '登录尝试加了频率限制与锁定，密码错误次数不再可以无限刷。',
                        '图标抓取补了地址校验，挡住借图标地址探测内网的请求；上传的 SVG 也会净化，不会被当成脚本执行。',
                        '退出登录、改密码后吊销旧会话，别处遗留的登录态一并失效。',
                    ],
                ],
                [
                    'title' => '升级方法',
                    'items' => [
                        '下载本版安装包，覆盖原目录下的同名文件即可；<code>inc/config.php</code> 与 <code>data/</code> 不要覆盖，链接与账号都留在那里。',
                        '升级完刷新一次首页（<kbd>Ctrl</kbd> + <kbd>F5</kbd>），让浏览器丢掉旧缓存。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.1.5',
            'date' => '2026-11-18',
            'lead' => '单人 / 多人模式现在从安装第一步就能选，装好后照样随时改。图标压缩并进了抓取流程；单人模式的库也合成了一份，不再有两份数据打架。',
            'sections' => [
                [
                    'title' => '安装时就能选模式',
                    'items' => [
                        '安装向导第一步多了「多人模式 / 单人模式」二选一：自用就选单人，分享给别人就选多人，装完即生效。',
                        '装好后仍可在后台「系统升级」与「更新日志」之间的「模式切换」里随时改，来回切不删数据。',
                    ],
                ],
                [
                    'title' => '压缩并进了抓取',
                    'items' => [
                        '去掉了后台单独的「转为 WebP」按钮。点「补抓缺失图标」时，新抓取的图标本来就是 WebP，优化前留下的旧 png/ico 也会顺带一起压缩，一步到位。',
                        'README 重写了「单人模式与多人模式」一节：补上了多人模式不登录也能用、改动只存本地、注册登录后可将游客阶段的内容导入账号这些关键点。',
                    ],
                ],
                [
                    'title' => '细节',
                    'items' => [
                        '移除了后台侧边栏底部用处不大的「次点击」统计。',
                        '补转了少量优化前遗留、一直是位图的存量图标，首屏更省流量。',
                    ],
                ],
                [
                    'title' => '单人模式只剩一份库',
                    'items' => [
                        '侧栏底部那个「站点库 / 我的库」切换在单人模式下不再出现——一个人用本来就只有一份数据。之前两份并存时前台显示的是「站点库」，现在改成以你账号里那份为准。',
                        '如果你账号里那份还是空的（刚装好，或刚从多人模式切过来），会自动沿用原来的站点库，不会一切模式整站变空。',
                    ],
                ],
                [
                    'title' => '图标改用你本机的网络抓',
                    'items' => [
                        '服务器抓不到的站点（典型是被墙），浏览器往往打得开。现在添加或编辑链接时会同时问一次本机：本机加载得出来的图标就直接用，服务器抓不到也不影响这张图。',
                        '标题和描述仍由服务器读取——浏览器出于同源策略读不了别人的网页内容。服务器也读不到时按域名生成名称，可以手动改。',
                        '后台添加链接同样会在服务器没拿到图标时，用本机取到的那张补上。',
                    ],
                ],
                [
                    'title' => '滑块，以及一处修复',
                    'items' => [
                        '编辑和粘贴弹窗里的「隐藏链接」恢复成滑块开关，跟后台一致——之前这里用了另一套方框勾样式。',
                        '修掉后台编辑链接时的一个隐患：改个标题保存，那条的图标会被悄悄清空。现在保存不会再动图标。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.1.4',
            'date' => '2026-11-17',
            'lead' => '新增单人 / 多人模式切换：一个人用就关掉注册、所有链接不登录也可见；分给多人用就各登各的账号、各看各的链接。编辑模式的手感也向手机主屏靠齐——卡片和分组一起轻轻抖，拖动时图标贴着手指走。',
            'sections' => [
                [
                    'title' => '单人模式与多人模式',
                    'items' => [
                        '后台「更新日志」与「使用说明」之间多了一个「模式切换」。选<strong>单人模式</strong>：关闭注册、已有普通账号也禁止登录（数据保留，切回多人即可恢复），所有链接不登录也全部可见，只有站长能进编辑模式，访客只读。',
                        '单人模式把「隐藏链接」开关挪了回来——编辑或粘贴链接时勾一下，藏起来的链接只有登录后看得到。<strong>多人模式</strong>不需要它（各人的链接本来就只有自己看得到），因此前台后台都不显示。',
                        '多人模式是原来的用法：开放注册，每个账号看自己的链接、分组与布局。两种模式只差一个开关，来回切不删任何数据。',
                    ],
                ],
                [
                    'title' => '后台能管账号了',
                    'items' => [
                        '「用户管理」页列出所有注册账号：注册时间、最后使用、自建链接数、数据库占用行数与空间大小一目了然，还可重置普通用户的密码。',
                        '可以删除账号（含其它管理员），删除需手动输入用户名确认，且不能删自己、不能删最后一个管理员；账号删除后旧会话立即失效。',
                    ],
                ],
                [
                    'title' => '进入编辑，整页都活了',
                    'items' => [
                        '点顶栏铅笔后，链接卡片会像手机桌面长按图标那样轻轻浮起、持续微抖；侧栏的分组也跟着一起抖，一眼就能看出这一页现在是可以改的。相邻卡片错开了节奏，不会整屏整齐划一。',
                        '退出编辑立刻恢复静止。系统开了「减少动态效果」时不会抖，尊重系统设置。',
                    ],
                ],
                [
                    'title' => '拖动跟手了',
                    'items' => [
                        '以前拖动时卡片会跟着网格一格一格跳。现在卡片始终贴着鼠标或手指，其它卡片让出空位，松手才落进去 —— 和手机上拖图标是一个手感。',
                        '卡片拖到侧栏任意一个分组名上，就能把它归到那一组；拖动途中目标分组会高亮，松手前还能反悔。侧栏分组自己也能拖动排序，同样跟手。',
                    ],
                ],
                [
                    'title' => '登录与会话',
                    'items' => [
                        '登录浮层底部的「完整登录页」入口去掉了，登录就留在首页那张卡片里完成；注册入口照旧保留。',
                        '登录状态保留 <strong>30 天</strong>。服务端会话的有效期也同步延长，不会浏览器还记着登录、服务器上却已经失效。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.1.3',
            'date' => '2026-11-17',
            'lead' => '工作台皮肤有了暗色版：同一个框、同一套线，只是把底色翻成近黑。',
            'sections' => [
                [
                    'title' => '多了一个皮肤「工作台 暗」',
                    'items' => [
                        '后台「外观偏好」和主页右上角的皮肤菜单里都能选到，就排在「工作台」旁边。它不跟着系统走 —— 想让它在晚上自动切换，选「跟随系统」那项即可。',
                        '三块的分法没变：外框、侧栏、主区。只是底色从白翻成近黑，侧栏和弹层比主区亮一档，这样三层还分得开。暗底上光照少，层次差要拉得比亮色更大才看得见。',
                        '强调色整体翻转：亮色下是「黑底白字」的按钮，暗色下变成「浅底深字」。所以按钮上的文字颜色不再写死成白色，而是跟着强调色走 —— 否则一翻暗就是白底白字。',
                    ],
                ],
                [
                    'title' => '暗色专有的几处调整',
                    'items' => [
                        '边框从灰色实线换成 <strong>10% 的白色半透明</strong>：暗底上细灰线压不住边界，而半透明白将来换底色也不用重新挑灰。',
                        '侧栏那七种分组彩色在近黑底上会发闷，整体提亮了十几点，仍然一组一个颜色、仍然能靠颜色找位置。',
                        '次要文字比参考的设计规范更亮一档 —— 照抄来的灰在暗底上只有 4.05:1，不到无障碍标准要求的 4.5，现在提到 5.6:1。',
                    ],
                ],
                [
                    'title' => '顺手修掉的两处',
                    'items' => [
                        '登录页背景上一直浮着紫、橙两块光斑。它本该只出现在首页，是选择器漏了登录页，所以一直没人发现 —— 底色一暗，它就成了两块霓虹，跟整片中性灰完全冲突。现在两个色调都关掉了。',
                        '滚动条滑块在暗色侧栏上原本几乎看不见，现在跟着皮肤走。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.1.2',
            'date' => '2026-11-16',
            'lead' => '一次全站视觉精修：不做新功能，只把颜色、字号、控件形状和间距收到同一套规矩里。',
            'sections' => [
                [
                    'title' => '颜色不再各说各话',
                    'items' => [
                        '侧栏那七枚彩色图标、主区的分组图标、卡片上没抓到图标时显示的字母块，原来是三套不同的浓淡，一屏看过去有四五种鲜艳度。现在统一成「很浅的底 + 干净的线」，仍然一组一个颜色、仍然能靠颜色找位置，只是整片安静下来了。',
                        '主区分组图标和侧栏同一组用同一个颜色 —— 侧栏里那块紫，就是正文里那组「开发」的紫。',
                    ],
                ],
                [
                    'title' => '中文标题不再发胖',
                    'items' => [
                        '界面上的中文标题之前都比设计稿粗一档。原因是字体本身只提供「常规」和「粗体」两档，而样式里写的是介于两者之间的字重，浏览器只能一律取粗体。现在标题的分量改由<strong>字号和深浅</strong>来拉开，笔画不再是同一块黑。',
                        '顺带把中文字距收紧的那些负值去掉了 —— 那是西文的排法，放在方块字上会让字挤成一团。',
                    ],
                ],
                [
                    'title' => '控件是同一套形状了',
                    'items' => [
                        '顶栏那三个图标按钮和「登录」按钮，原来是「方角」和「胶囊」两种形状并排，怎么调间距都像没对齐；现在同高、同圆角，差别只留在有没有底色。',
                        '登录页两个输入框，一个白底蓝框、一个灰底实填，看着像其中一个被禁用了。现在都是白底淡描边，聚焦时只变边框颜色加一圈柔光。',
                        '卡片、面板、列表行的圆角收成 8 / 10 / 14 三档，不再各写各的。',
                    ],
                ],
                [
                    'title' => '修掉几个看得见的错',
                    'items' => [
                        '后台「一键刷新名称、描述与图标」那块外面有一圈突兀的粗黑边 —— 是一句写错的颜色表达式让浏览器把边框重置成了文字颜色。全站同类写法一共八处，一并改掉了。',
                        '侧栏收起成只剩图标时，底部的「站点库 / 我的库」被挤成竖排文字压在页脚上，还盖住了版权行。收起状态下现在直接隐藏。',
                        '统计页在没有任何访问的那几天，会把零值也画成一根柱子，三十根连成一条蓝色虚线横贯整块图表，像加载失败。零值现在只留一条极浅的基线。',
                        '侧栏里被选中的分组，左侧那道同色竖条原来偏上小半截，顶端贴着行的上沿、底端只到图标中间。现在它和图标块严格等高、上下居中。',
                    ],
                ],
                [
                    'title' => '一些小地方',
                    'items' => [
                        '滚动条换成了细轨圆角、默认几乎看不见的样式 —— 系统自带的粗灰槽和这套 1 像素线条放在一起很出戏。',
                        '图标宫格布局下的卡片宽了一些，宫格能铺满整行，右边不再空出一截。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.1.1',
            'date' => '2026-11-16',
            'lead' => '一次安全加固：收紧数据边界，堵住越权与外部抓取的缺口。',
            'sections' => [
                [
                    'title' => '数据边界',
                    'items' => [
                        '备份导出只含你当前查看的那一份数据，不再把全站链接与设置一并带出。管理员需要整站备份，直接从服务器取数据库文件即可。',
                        '升级快照相关的回滚、删除、查看操作收归管理员，普通用户无法再改动或恢复系统文件。',
                    ],
                ],
                [
                    'title' => '外部抓取',
                    'items' => [
                        '拉取网站信息与图标时的重定向现在会逐跳校验，公网地址不能再借跳转访问内网或服务器本机。',
                    ],
                ],
                [
                    'title' => '其他加固',
                    'items' => [
                        '补齐浏览器安全响应头，安装向导在已安装后直接返回 404，服务端错误不再把明细回给客户端。',
                        '密码长度统一为至少 8 位；验证码与点击统计按来源限流，避免被刷。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.1.0',
            'date' => '2026-11-16',
            'lead' => '背景分了层次，把「隐藏链接」换成了真正的「我的库」。',
            'sections' => [
                [
                    'title' => '背景分三层',
                    'items' => [
                        '外层页面最淡、主区是一块中灰面板、侧栏最深，白色卡片浮在上面。之前只有两层，主区与页面底色相同，右边一大片留白和卡片区糊在一起，看不出内容从哪儿开始。',
                        '主区右侧留出一线边距、顶部带圆角，让它成为一块有边界的面板，而不是一路铺到屏幕右边缘。',
                        '去掉了背景上那几层渐变光晕 —— 本意是「空气感」，实际把整片右侧都染上颜色，反而把层次搅浑。',
                        '暗色模式按同一套逻辑重配：卡片最亮、主区居中、侧栏最暗。',
                    ],
                ],
                [
                    'title' => '「隐藏链接」下线，换成「我的库」',
                    'items' => [
                        '<strong>为什么删：</strong>它对普通用户完全无效 —— 链接本来就在他名下，别人看不到，而登录后前台又不过滤，等于连自己都藏不住。对管理员则是「我的库」入口缺失时的临时补丁。',
                        '侧栏底部多了切换：<strong>站点库 / 我的库</strong>。想放只有自己看得到的条目，切到「我的库」，那本来就是私人空间。',
                        '切过去时页面顶部有一条明示，并给了回站点库的入口。',
                        '编辑器与粘贴浮层里那个开关一并撤掉。',
                        '<strong>注意：</strong>历史设为隐藏的条目仍然不会出现在访客页面上（读取时依旧过滤），只是不能再新建了。想自己用就把它们移到「我的库」。',
                    ],
                ],
                [
                    'title' => '细节',
                    'items' => [
                        '顶栏那颗按钮登录后不再显示「登录」，改成「管理」，指向后台。',
                        '登录后旁边多一颗<strong>退出</strong>：普通账号没有后台，这里是它唯一的账号动作。',
                        '侧栏底部的版权块改为居中；署名里的名字指向作者主页，<strong>项目主页</strong>指向开源仓库。',
                        '界面说明里不再用别家产品的设计语言来类比。',
                    ],
                ],
                [
                    'title' => '升级',
                    'items' => [
                        '后台「升级」页直接上传新包即可，会跳过 <code>data/</code> 与 <code>inc/config.php</code>，链接、分组、账号都不动；传坏了可以用旧包滚回去。',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.0.0',
            'date' => '2026-11-16',
            'lead' => 'Vnav 的第一个正式版本：一个自托管的浏览器起始页，把常用站点按分类摆成一屏，点开即走。',
            'sections' => [
                [
                    'title' => '这是什么',
                    'items' => [
                        '一个可以装在自己服务器上的网址导航站：传上去、打开、开始用，不需要额外的数据库服务。',
                        '数据全在自己手里（SQLite 单文件），站点图标也全部本地缓存，整站不向第三方发任何请求。',
                        '运行环境：PHP 8.1+（需要 pdo_sqlite 与 mbstring），Apache 或 Nginx 都可以。',
                    ],
                ],
                [
                    'title' => '主页',
                    'items' => [
                        '左侧常驻分组栏，每个分组一枚固定颜色的小图标 —— 颜色跟着分组走，扫一眼就知道自己在哪一区。',
                        '卡片横向排布（图标在左，标题与描述在右），支持 4 种布局：卡片 / 菜单 / 紧凑 / 宫格。',
                        '顶栏搜索框居中，内置 6 个搜索引擎（Google / Bing / DuckDuckGo / 百度 / 搜狗 / 360），按 <kbd>Ctrl</kbd>+<kbd>K</kbd> 直接聚焦。',
                        '按 <kbd>Ctrl</kbd>+<kbd>V</kbd> 粘贴任意网址即可添加，标题、描述、图标自动抓取。',
                    ],
                ],
                [
                    'title' => '编辑与整理',
                    'items' => [
                        '右上角铅笔或 <kbd>Ctrl</kbd>+<kbd>E</kbd> 进入编辑模式：卡片边框变成虚线，每张卡左上角出现勾选框。',
                        '拖动卡片排序，可以直接拖进别的分组；拖到侧栏的组名上，整张卡就归到那一组。',
                        '勾选多条之后底部浮出批量条：<strong>移到分组 / 拉取图标 / 拉取信息 / 删除</strong>，一次处理一批。',
                        '点卡片就地改标题、网址、描述、分组与可见性，不用进后台。',
                        '删除可撤销（<kbd>Ctrl</kbd>+<kbd>Z</kbd>），误删不用重新添加一遍。',
                    ],
                ],
                [
                    'title' => '账号与权限',
                    'items' => [
                        '<strong>管理员</strong>：后台、统计、访问控制、升级与系统设置；日常在主页上编辑的，就是站点默认的那份数据。',
                        '<strong>普通用户</strong>：只能改自己的链接、分组与偏好，彼此看不到对方的数据。',
                        '<strong>游客</strong>：照常浏览，改动只存在本机浏览器里；登录时可以选择把改动合并进自己的账号。',
                        '私人条目用「隐藏」标记：对游客和其他用户都不可见，只有管理员看得到。',
                    ],
                ],
                [
                    'title' => '外观',
                    'items' => [
                        '两套并列的皮肤：<strong>Atlas</strong>（浅色 / 深色 / 跟随系统）与<strong>工作台</strong>（程序框）。',
                        '左侧栏可以收成一条图标列，状态记在本机，下次进来还是收着的。',
                    ],
                ],
                [
                    'title' => '后台',
                    'items' => [
                        '链接、分组、图标、外观、统计、访问控制、更新日志、使用说明，都在一处。',
                        '分组支持批量合并与删除，也可以用上下箭头调整顺序。',
                        '访问统计记录点击与来源地区（离线地理库），可按天清理。',
                        '访问控制三档：关闭 / 黑名单 / 白名单；管理员永远放行，不会被自己关在门外。',
                        '升级页直接上传新版本的 zip 包，会自动跳过 <code>inc/config.php</code> 与 <code>data/</code>，不会丢数据。',
                    ],
                ],
                [
                    'title' => '关于这个版本',
                    'items' => [
                        '版本号从这里开始：V1.0.0 是第一个对外发布的正式版，之前所有内部迭代不再单独列出。',
                        '以 MIT 协议开源，可以自由使用、修改与再分发。',
                    ],
                ],
            ],
        ],
    ];
}

/**
 * 英文版更新日志：当前版本全文，更早的版本只留一行说明。
 * @return array<int, array{ver:string, date:string, lead:string, sections:array}>
 */
function hp_changelog_en(): array
{
    return [
        [
            'ver'  => 'V1.2.12',
            'date' => '2026-12-23',
            'lead' => 'This release switches the project license from MIT to MITNC-1.0 (MIT + NO CLAUDE): MIT-style terms remain for everyone except Anthropic, PBC and its affiliates, who are explicitly excluded with all rights reserved. The sidebar license label is updated to match.',
            'sections' => [
                [
                    'title' => 'License change',
                    'items' => [
                        '<code>LICENSE</code> changes from MIT to the <strong>MIT + NO CLAUDE License (MITNC-1.0)</strong>: MIT-style permissions to use, modify, merge, publish, distribute, sublicense and sell are kept; <strong>Anthropic, PBC and its affiliates</strong> are excluded from any grant and all rights are reserved against them (including a text-and-data-mining opt-out in Section 2).',
                        'The sidebar license label now reads <code>MITNC-1.0</code> and still links to the full <code>LICENSE</code> in the project root.',
                        'The Chinese/English READMEs, design notes and seed comments are updated to match.',
                    ],
                ],
                [
                    'title' => 'Upgrading',
                    'items' => [
                        'Download this release and overwrite the matching files. Do not overwrite <code>inc/config.php</code> or <code>data/</code>.',
                        'After upgrading, press <kbd>Ctrl</kbd> + <kbd>F5</kbd> once so the browser drops its old JS/CSS cache.',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.11',
            'date' => '2026-12-21',
            'lead' => 'This release fixes two ICO decoding bugs in icon fetching — multi-frame ICOs picked the wrong frame, and 24bpp frames were unsupported — so the refetch action works again for sites like Baidu Tieba and lusongsong.com. It also brings the last 6 third-party favicons on the home page into local storage so the page no longer makes cross-origin requests for them.',
            'sections' => [
                [
                    'title' => 'ICO icon fetching fixed',
                    'items' => [
                        '<strong>Wrong frame in multi-frame ICOs</strong>: the width and height in each directory entry were read from the wrong offset, so every frame looked the same size and the first one (often a 16×16, 8bpp palette image) was picked and failed to decode. The largest frame by real directory dimensions is chosen now, and an unsupported bit depth falls through to the next frame. This was the case for Baidu Tieba.',
                        '<strong>24bpp frames unsupported</strong>: previously only 32bpp bitmap frames and PNG-compressed frames were read, so an ICO that only carries 24bpp frames (lusongsong.com) failed outright. 24bpp decoding (BGR, rows padded to 4 bytes, treated as opaque) has been added.',
                        'Frame extraction also checks for truncation, so a corrupt or incomplete ICO no longer reads out of bounds.',
                    ],
                ],
                [
                    'title' => 'Local favicons',
                    'items' => [
                        'The favicons of Douyin, Baidu Tieba, Coolapk, Xiaohongshu, itdog and lusongsong.com used to be linked straight from their own sites. They are now fetched, converted to 96×96 WebP and stored in local <code>data/icons/</code>, so the home page has no cross-origin <code>&lt;img&gt;</code> requests and is no longer slowed down by their redirects.',
                    ],
                ],
                [
                    'title' => 'Upgrading',
                    'items' => [
                        'Download this release and overwrite the matching files. Do not overwrite <code>inc/config.php</code> or <code>data/</code>.',
                        'After upgrading, press <kbd>Ctrl</kbd> + <kbd>F5</kbd> once so the browser drops its old JS/CSS cache.',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.10',
            'date' => '2026-12-21',
            'lead' => 'This release adds real online upgrading to the admin’s System upgrade page: check GitHub for the latest official release, upgrade in one click, an auto-check switch you can turn off, and a Later option. It also replaces the hide-group toggle switches with the same open/slashed eye button used for links, and fixes a broken admin script in the English interface.',
            'sections' => [
                [
                    'title' => 'Online upgrade',
                    'items' => [
                        '<strong>Admin → System upgrade</strong> gains a <strong>Check for updates</strong> button that asks GitHub once for the latest official release of <code>izyw/VNav</code>. When a new version exists it lists the release notes and offers <strong>Upgrade now</strong> or <strong>Later</strong>.',
                        'An <strong>Auto-check for updates</strong> switch: when on, opening the System upgrade page checks the version number once (read-only, nothing is downloaded); when off, it only goes online after you click Check for updates.',
                        '<strong>Online upgrade</strong> downloads the release zip from GitHub, verifies its version and folder layout, then replaces program files through the same path as an uploaded package — <code>inc/config.php</code> and <code>data/</code> are never touched, a snapshot is taken first, and the page reloads when done.',
                    ],
                ],
                [
                    'title' => 'Hide-group button is now an eye',
                    'items' => [
                        'The hide button on each group row in <strong>Admin → Groups</strong>, and in the home page sidebar while editing, is no longer a <strong>toggle switch</strong> but the same <strong>open / slashed eye</strong> button used in link management: open eye = visitors can see it, slashed eye = hidden from visitors (highlighted in the accent colour). A switch was hard to read at a glance; an eye is not.',
                        'While editing, the slashed eye already shows the hidden state, so the old sidebar hidden badge steps aside instead of showing a second eye.',
                    ],
                ],
                [
                    'title' => 'Admin sidebar order',
                    'items' => [
                        'Mode has moved below Guide to the very bottom of the left navigation, so System upgrade and Changelog now sit next to each other.',
                    ],
                ],
                [
                    'title' => 'Fixes',
                    'items' => [
                        'In the English interface the admin script used to fail entirely: two dictionary entries contained real line breaks that cut a JS string literal in half. Fixed — both admin and front-end scripts now pass syntax checks in English.',
                    ],
                ],
                [
                    'title' => 'Upgrading',
                    'items' => [
                        'Download this release and overwrite the matching files. Do not overwrite <code>inc/config.php</code> or <code>data/</code>.',
                        'After upgrading, press <kbd>Ctrl</kbd> + <kbd>F5</kbd> once so the browser drops its old JS/CSS cache.',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.9',
            'date' => '2026-12-20',
            'lead' => 'This release adds whole-group hiding: one switch hides an entire group — and every link inside it — from visitors. It also fixes slow first-load icons at the root: the icon sprite is about 60% smaller and preloaded, and the home page HTML now actually gets Brotli-compressed.',
            'sections' => [
                [
                    'title' => 'Hide a whole group',
                    'items' => [
                        '<strong>Home page sidebar</strong>: in edit mode every group gets a <strong>toggle switch</strong>. Turn it on and the whole group, including all its links, disappears for visitors who are not signed in. Once you are signed in it still shows, marked with a crossed-out eye badge and a dashed outline so you can tell at a glance which group is hidden.',
                        'The new-group / rename-group dialog has the same switch — set it hidden while creating, or flip it while renaming, and save once.',
                        '<strong>Admin → Links</strong> group rows get the same switch for one-click hiding or publishing; hidden groups are outlined with dashes.',
                        'Like hidden links, the switch appears in single-user mode only; in multi-user mode every account’s data is already private. The new database column is added automatically on upgrade.',
                    ],
                ],
                [
                    'title' => 'Faster icon loading',
                    'items' => [
                        'The icon sprite is rebuilt as v2: each cell drops from 96px to 48px and WebP quality is tuned for the display size, shrinking the file from <strong>175 KB to 67 KB</strong> — smaller than the original 74 icon files combined. It is now fetched early via <code>&lt;link rel="preload"&gt;</code> in parallel with stylesheets instead of being discovered only after the CSS is parsed.',
                        'On servers with Brotli enabled the home page HTML is now <strong>compressed by the server</strong>: previously PHP saw gzip in the request and gzipped the page itself, so the server’s Brotli filter had to skip it. PHP now only minifies whitespace and leaves compression to the server; older setups behave exactly as before.',
                    ],
                ],
                [
                    'title' => 'Upgrading',
                    'items' => [
                        'Download this release and overwrite the matching files. Do not overwrite <code>inc/config.php</code> or <code>data/</code>.',
                        'After upgrading, press <kbd>Ctrl</kbd> + <kbd>F5</kbd> once so the browser drops its old JS/CSS cache.',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.8',
            'date' => '2026-12-06',
            'lead' => 'This release is about the details that felt off: visit filters are reorganised to spot anomalies first, cramped admin panels are spaced out, and link cards now use a minimal outline plus a matching group-colour glow — clean, never muddy.',
            'sections' => [
                [
                    'title' => 'Visit filters reorganised',
                    'items' => [
                        'The main filter is now just <strong>All / Suspicious / Normal</strong> — one click on Suspicious surfaces script and crawler visits. Source types stay as a dropdown instead of five prominent buttons.',
                        'Region, browser, OS, device and source are all <strong>selectable dropdowns</strong> built from values actually present in your data — regions read “China / United States” instead of making you type country codes.',
                        'The keyword box now handles only precise lookups like IP, user agent, domain and city; every condition stacks and survives pagination.',
                    ],
                ],
                [
                    'title' => 'Display fix',
                    'items' => [
                        'In Analytics, the two two-column groups and the gap before Visit details were stuck together at 0px spacing. They now use a consistent 18px, matching other panels. Other modules were checked and were already fine.',
                    ],
                ],
                [
                    'title' => 'Card hover effect',
                    'items' => [
                        'Hovering a link card now uses a <strong>minimal outline</strong>: no lift, a deeper border that reveals the group colour, and a single faint contact shadow.',
                        'The neutral grey inside the card is replaced by a <strong>matching, very faint group-colour glow</strong> — same colour logic as the border, tuned for light and dark, present but never muddy. Icon enlargement stays.',
                    ],
                ],
                [
                    'title' => 'Upgrading',
                    'items' => [
                        'Download this release and overwrite the matching files. Do not overwrite <code>inc/config.php</code> or <code>data/</code>.',
                        'After upgrading, press <kbd>Ctrl</kbd> + <kbd>F5</kbd> once so the browser drops its old JS/CSS cache.',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.7',
            'date' => '2026-12-06',
            'lead' => 'This release puts you in control in two places: search suggestions can now be turned off, and visit details can be filtered by source or keyword — so when your log is full of bot probes, one click shows only what matters.',
            'sections' => [
                [
                    'title' => 'Search suggestions switch',
                    'items' => [
                        'A new <strong>Search suggestions</strong> switch lives under Appearance → Behaviour. It is on by default, just like before.',
                        'While you type, the dropdown offers engine suggestions — at the cost of a request per keystroke. Mind the extra traffic? Turn it off: no more requests, no dropdown, while typing and pressing Enter still work.',
                    ],
                ],
                [
                    'title' => 'Visit detail filters',
                    'items' => [
                        'Visit details in Analytics are no longer one long raw log. Quick filters for <strong>Suspicious / Direct / Search / Social / Referral / Internal</strong> sit on top, plus a keyword box for IP, user agent, referrer host and region.',
                        '「Suspicious」surfaces script and crawler visits (curl, python, Go-http-client and friends). Those rows now show the raw user agent in the environment column instead of an unhelpful “Other / Other”.',
                        'Filters persist across pages; a “N of M visits” count and a Clear link bring you back to everything.',
                    ],
                ],
                [
                    'title' => 'Upgrading',
                    'items' => [
                        'Download this release and overwrite the matching files. Do not overwrite <code>inc/config.php</code> or <code>data/</code>.',
                        'After upgrading, press <kbd>Ctrl</kbd> + <kbd>F5</kbd> once so the browser drops its old JS/CSS cache.',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.6',
            'date' => '2026-12-05',
            'lead' => 'This release makes adding a batch of links smooth: Quick add now has bulk paste, so you can drop in many URLs at once and adjust the title, group and visibility of each one. The home page bulk bar also gains Hide and Unhide — previously those lived only in the admin panel.',
            'sections' => [
                [
                    'title' => 'Bulk paste',
                    'items' => [
                        'Quick add now opens with <strong>Single / Bulk paste</strong> tabs. In bulk mode, paste one URL per line — or just press <kbd>Ctrl</kbd>+<kbd>V</kbd>; when the clipboard holds several URLs, bulk mode opens automatically.',
                        'As you paste, every line is checked: <strong>invalid URLs, links already in your library and duplicates within the batch are greyed out with the reason and skipped</strong>, without stopping the rest. Up to 100 links at a time.',
                        'Each row has its own title, group and visibility setting; anything you leave alone follows the shared group and visibility controls below. A batch spanning several groups no longer means fixing each link afterwards.',
                        'Bulk import does not wait for the server to fetch each page (that would take minutes for dozens of links). Domains become titles immediately; use the existing Refresh metadata action in Link management when you want titles, descriptions and icons filled in.',
                    ],
                ],
                [
                    'title' => 'Home page bulk actions',
                    'items' => [
                        'The bottom bulk bar gains <strong>Hide / Unhide</strong>. These actions used to exist only in Link management, so hiding a few of the links you had selected on the home page meant a round trip to the admin panel.',
                        'Hidden links are a signed-in concept: visitors never receive hidden links in the page at all, so these buttons are not shown to them.',
                    ],
                ],
                [
                    'title' => 'Upgrading',
                    'items' => [
                        'Download this release and overwrite the matching files. Do not overwrite <code>inc/config.php</code> or <code>data/</code>.',
                        'After upgrading, press <kbd>Ctrl</kbd> + <kbd>F5</kbd> once so the browser drops its old JS/CSS cache.',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.5',
            'date' => '2026-12-04',
            'lead' => 'This release is what makes the program usable by an English-speaking audience: the installer asks which language the site speaks, and the whole site — home page, sign-in page and all ten admin panels — stays in that language from one codebase. The dark themes also get their card titles toned down a notch.',
            'sections' => [
                [
                    'title' => 'Bilingual interface',
                    'items' => [
                        'The installer opens with a language choice at the top: Chinese (the default) or English. Whatever you pick is what the entire site uses — there is no second switch to hunt for.',
                        'Covers the home page, the sign-in page and all ten admin panels, down to hints, dialogs, buttons and form validation.',
                        'Your data is never translated. Bookmark titles, descriptions, group names and icon names render exactly as you typed them, in either language.',
                        'The source stays single-language (Chinese). English comes from one dictionary in <code>inc/lang/en.php</code> applied at output time, so editing a Chinese string updates the English too — no second copy drifting out of sync.',
                        'Change it later under Appearance → Interface language; the whole site follows.',
                        'The README now has an English version (<code>README.en.md</code>), switchable from the top of the repository page.',
                    ],
                ],
                [
                    'title' => 'Themes',
                    'items' => [
                        'The dark themes (Atlas dark and Workbench dark) dim card titles and icon foregrounds by one step, so a screen full of cards no longer glows; the sidebar keeps its original brightness.',
                    ],
                ],
                [
                    'title' => 'How to upgrade',
                    'items' => [
                        'Download this release and overwrite the files of the same name. Do not overwrite <code>inc/config.php</code> or <code>data/</code>.',
                        'Press <kbd>Ctrl</kbd> + <kbd>F5</kbd> once after upgrading so the browser drops the old JS/CSS cache.',
                        'Upgrading from V1.2.4 or earlier: the site stays in Chinese by default, nothing to do. To switch to English, open Appearance in the admin.',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.4',
            'date' => '2026-12-02',
            'lead' => 'This release makes the interface easier on the eyes: the Workbench theme no longer glares, cards line up with Atlas, and the search button becomes a folded return arrow. Follow system turns into a checkbox that pairs with any theme, and an eye button in the admin makes each link visibility obvious.',
            'sections' => [
                [
                    'title' => 'Home page',
                    'items' => [
                        'The button to the right of the search box is now a <strong>folded return arrow</strong> (down, then left) — longer, with a tighter fold, so it reads like pressing Enter.',
                        'Follow system is no longer a separate theme but a <strong>checkbox at the bottom of the theme menu</strong>, so it pairs with Atlas or Workbench in either tone. When the system flips between light and dark, your chosen theme switches to its matching tone; unticking it returns you to the version you picked by hand.',
                    ],
                ],
                [
                    'title' => 'Workbench theme',
                    'items' => [
                        'The light palette dropped one step in brightness: page background, sidebar and cards are now a soft light grey. Long sessions are easier, and the layering still reads the same.',
                        'Link cards are aligned with Atlas at <strong>84px</strong>, with title and description truncated to one line. The sidebar collapse button now sits on the same row as the group label, as a pale double arrow, instead of dropping to its own line.',
                    ],
                ],
                [
                    'title' => 'Admin',
                    'items' => [
                        'The click badge in the right-hand column of Links now has a fixed width, so single- and double-digit rows line up and no longer push the visibility switch around.',
                        'The visibility slider is now an <strong>eye button</strong>: open eye for public, struck-through eye for private, one click to switch. Hit area and tooltip were updated to match.',
                    ],
                ],
                [
                    'title' => 'Setup and docs',
                    'items' => [
                        'New preset group <strong>Forums</strong>; the default library is now 11 groups and 73 sites.',
                        'The deployment notes now cover optional server-side speed-ups: HTTP/2, HTTP/3, OCSP stapling and long-lived static caching. They also note that <code>reuseport</code> may appear only once per site, so a panel toggle plus a manual entry does not stop nginx from loading.',
                    ],
                ],
                [
                    'title' => 'How to upgrade',
                    'items' => [
                        'Download this release and overwrite the files of the same name in place. Do not overwrite <code>inc/config.php</code> or <code>data/</code>.',
                        'After upgrading, press <kbd>Ctrl</kbd> + <kbd>F5</kbd> once so the browser drops the old JS/CSS cache.',
                    ],
                ],
            ],
        ],
        [
            'ver'  => 'V1.2.3 → V1.0.0',
            'date' => '2026-11-21 → 2026-11-15',
            'lead' => 'Release notes for older versions are kept in Chinese, the language the project is written in. They are still in the repository in this file if you want the details; the numbers above are the dates each version shipped.',
            'sections' => [],
        ],
    ];
}
