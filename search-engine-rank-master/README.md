<h1 align="center"> Search-Engine-Rank </h1>

<p align="center"> 根据关键词获取网站在各大搜索引擎的排名情况</p>

[![Latest Stable Version](https://poser.pugx.org/tim168/search-engine-rank/v/stable)](https://packagist.org/packages/tim168/search-engine-rank)
[![License](https://poser.pugx.org/tim168/search-engine-rank/license)](https://packagist.org/packages/tim168/search-engine-rank)
[![Latest Unstable Version](https://poser.pugx.org/tim168/search-engine-rank/v/unstable)](https://packagist.org/packages/tim168/search-engine-rank)
[![composer.lock](https://poser.pugx.org/tim168/search-engine-rank/composerlock)](https://packagist.org/packages/tim168/search-engine-rank)
<a href="https://www.php.net/"><img src="https://img.shields.io/badge/php-%3E%3D7.2-blue"></a>

README: [中文](https://github.com/TIM168/search-engine-rank/blob/master/README.md "中文")/[English](https://github.com/TIM168/search-engine-rank/blob/master/README-en.md "English")

## 前言
#### 仅供学习交流，切勿商用！
#### 未设置代理ip的情况下，请谨慎使用！

## 安装

```shell
$ composer require tim168/search-engine-rank
```

## 使用
    require __DIR__ .'/vendor/autoload.php';

    use Tim168\SearchEngineRank\SearchEngineRank;
	
	//关键字
    $keyword = '华为';
    
	//查询的页码
    $page = 1;
    
	//查询的网址
    $url = 'https://www.huawei.com/';
	
	//代理ip（若不设置，默认用本地ip）
	$proxy = "112.245.21.58:548";
	
	//超时时间
	$timeout = 5；
	
	$rank = SearchEngineRank::getRank(\Tim168\SearchEngineRank\Enum\SearchEngineEnum::PC_360, $keyword, $page, $proxy, $url,$timeout);
	
	//返回排名数组
	return $rank;

## Word 模板套用工具（交互页面）

> 适用于快速将模板中的字体、段落、页眉页脚和编号样式应用到新文档。

### 小白一步步指引

1. **进入项目目录**（确保当前在 `search-engine-rank-master` 文件夹内）。
2. **安装依赖**（第一次使用需要）：  
   ```shell
   composer install
   ```
   > 如果提示网络问题或安装失败，可以先跳过此步，直接看第 3 步。
3. **自动运行（推荐）**：  
   - macOS / Linux：
     ```shell
     bash scripts/start.sh
     ```
   - Windows（PowerShell）：
     ```powershell
     .\\scripts\\start.bat
     ```
   运行后会自动启动本地服务并提示访问地址。
4. **手动启动本地服务**（如果不想用脚本）：  
   ```shell
   php -S 0.0.0.0:8000 -t public
   ```
5. **打开浏览器访问**：`http://localhost:8000`
6. **上传文件**：  
   - “上传模板（.docx）”：选择你的模板 Word 文件  
   - “上传需要套用模板的文档（.docx）”：选择要应用模板的文档
7. **点击“生成并下载”**：浏览器会自动下载套用后的文件。

### 常见问题
- **只能用 .docx 吗？** 是的，目前仅支持 `.docx` 格式。
- **点了没反应？** 请确认服务窗口仍在运行，并检查是否有报错提示。
- **提示 `Class 'ZipArchive' not found`？** 说明 PHP 未启用 zip 扩展。请在 `php.ini` 中启用 `extension=zip`，重启服务后再试。

## 目前支持的搜索引擎
|  名称| 标示  | 备注  |
| :------------ | :------------ |:------------ |
| 百度 | SearchEngineEnum::PC_BAI_DU  |pc-bai-du  |
| 移动百度  | SearchEngineEnum::M_BAI_DU  |m-bai-du  |
| 360  | SearchEngineEnum::PC_360  |pc-360  |
| 搜狗  | SearchEngineEnum::PC_SOU_GOU  |pc-sou-gou  |

## 搜索原理


## License
**MIT**

## 后语
#### 欢迎Star
