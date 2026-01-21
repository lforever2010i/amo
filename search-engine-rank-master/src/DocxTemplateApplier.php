<?php

namespace Tim168\SearchEngineRank;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use ZipArchive;

class DocxTemplateApplier
{
    private const WORD_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    private const RELS_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private const DOC_REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    public function apply(string $templatePath, string $sourcePath, string $outputPath): void
    {
        if (!is_file($templatePath)) {
            throw new RuntimeException('模板文件不存在。');
        }
        if (!is_file($sourcePath)) {
            throw new RuntimeException('需要套用的文档不存在。');
        }

        if (!copy($sourcePath, $outputPath)) {
            throw new RuntimeException('无法创建输出文件。');
        }

        $templateZip = new ZipArchive();
        $outputZip = new ZipArchive();

        if ($templateZip->open($templatePath) !== true) {
            throw new RuntimeException('无法读取模板文件。');
        }
        if ($outputZip->open($outputPath) !== true) {
            throw new RuntimeException('无法打开输出文件。');
        }

        $formatFiles = [
            'word/styles.xml',
            'word/stylesWithEffects.xml',
            'word/theme/theme1.xml',
            'word/settings.xml',
            'word/numbering.xml',
            'word/fontTable.xml',
            'word/webSettings.xml',
        ];

        foreach ($formatFiles as $file) {
            $this->copyZipEntry($templateZip, $outputZip, $file);
        }

        $headerFooterFiles = $this->copyHeaderFooterFiles($templateZip, $outputZip);

        $this->mergeRelationships($templateZip, $outputZip, $headerFooterFiles);
        $this->mergeContentTypes($templateZip, $outputZip, $headerFooterFiles);
        $this->replaceSectionProperties($templateZip, $outputZip);

        $templateZip->close();
        $outputZip->close();
    }

    private function copyZipEntry(ZipArchive $source, ZipArchive $target, string $path): void
    {
        $content = $source->getFromName($path);
        if ($content === false) {
            return;
        }

        $target->deleteName($path);
        $target->addFromString($path, $content);
    }

    /**
     * @return string[]
     */
    private function copyHeaderFooterFiles(ZipArchive $templateZip, ZipArchive $outputZip): array
    {
        $headerFooterFiles = [];

        for ($i = 0; $i < $templateZip->numFiles; $i++) {
            $stat = $templateZip->statIndex($i);
            if (!$stat || !isset($stat['name'])) {
                continue;
            }

            $name = $stat['name'];
            if (preg_match('/^word\/(header|footer)\d+\.xml$/', $name) === 1) {
                $headerFooterFiles[] = $name;
                $this->copyZipEntry($templateZip, $outputZip, $name);
            }
        }

        return $headerFooterFiles;
    }

    /**
     * @param string[] $headerFooterFiles
     */
    private function mergeRelationships(ZipArchive $templateZip, ZipArchive $outputZip, array $headerFooterFiles): void
    {
        $templateRels = $templateZip->getFromName('word/_rels/document.xml.rels');
        $outputRels = $outputZip->getFromName('word/_rels/document.xml.rels');

        if ($templateRels === false || $outputRels === false) {
            return;
        }

        $templateDoc = new DOMDocument();
        $templateDoc->loadXML($templateRels);
        $templateXPath = new DOMXPath($templateDoc);
        $templateXPath->registerNamespace('r', self::RELS_NS);

        $outputDoc = new DOMDocument();
        $outputDoc->loadXML($outputRels);
        $outputXPath = new DOMXPath($outputDoc);
        $outputXPath->registerNamespace('r', self::RELS_NS);

        $existingIds = [];
        foreach ($outputXPath->query('/r:Relationships/r:Relationship') as $rel) {
            /** @var \DOMElement $rel */
            $existingIds[$rel->getAttribute('Id')] = true;
        }

        $idMap = [];
        foreach ($templateXPath->query('/r:Relationships/r:Relationship') as $rel) {
            /** @var \DOMElement $rel */
            $type = $rel->getAttribute('Type');
            if (strpos($type, '/header') === false && strpos($type, '/footer') === false) {
                continue;
            }

            $oldId = $rel->getAttribute('Id');
            $newId = $oldId;
            if (isset($existingIds[$newId])) {
                $newId = $this->nextRelationshipId($existingIds);
            }

            $idMap[$oldId] = $newId;
            $existingIds[$newId] = true;

            $newRel = $outputDoc->createElementNS(self::RELS_NS, 'Relationship');
            $newRel->setAttribute('Id', $newId);
            $newRel->setAttribute('Type', $type);
            $newRel->setAttribute('Target', $rel->getAttribute('Target'));
            $outputDoc->documentElement->appendChild($newRel);
        }

        if (!empty($idMap)) {
            $this->updateSectionReferences($templateZip, $outputZip, $idMap);
        }

        $outputZip->deleteName('word/_rels/document.xml.rels');
        $outputZip->addFromString('word/_rels/document.xml.rels', $outputDoc->saveXML());
    }

    /**
     * @param array<string, string> $idMap
     */
    private function updateSectionReferences(ZipArchive $templateZip, ZipArchive $outputZip, array $idMap): void
    {
        $templateXml = $templateZip->getFromName('word/document.xml');
        if ($templateXml === false) {
            return;
        }

        $templateDoc = new DOMDocument();
        $templateDoc->loadXML($templateXml);
        $templateXPath = new DOMXPath($templateDoc);
        $templateXPath->registerNamespace('w', self::WORD_NS);
        $templateXPath->registerNamespace('r', self::DOC_REL_NS);

        foreach ($templateXPath->query('//w:sectPr//w:headerReference | //w:sectPr//w:footerReference') as $node) {
            /** @var \DOMElement $node */
            $oldId = $node->getAttributeNS(self::DOC_REL_NS, 'id');
            if ($oldId !== '' && isset($idMap[$oldId])) {
                $node->setAttributeNS(self::DOC_REL_NS, 'r:id', $idMap[$oldId]);
            }
        }

        $outputZip->deleteName('word/template-sectpr.xml');
        $outputZip->addFromString('word/template-sectpr.xml', $templateDoc->saveXML());
    }

    private function replaceSectionProperties(ZipArchive $templateZip, ZipArchive $outputZip): void
    {
        $templateXml = $outputZip->getFromName('word/template-sectpr.xml');
        if ($templateXml === false) {
            $templateXml = $templateZip->getFromName('word/document.xml');
            if ($templateXml === false) {
                return;
            }
        }

        $sourceXml = $outputZip->getFromName('word/document.xml');
        if ($sourceXml === false) {
            return;
        }

        $templateDoc = new DOMDocument();
        $templateDoc->loadXML($templateXml);
        $templateXPath = new DOMXPath($templateDoc);
        $templateXPath->registerNamespace('w', self::WORD_NS);
        $templateSectPr = $this->getLastSectionProperties($templateXPath);

        $sourceDoc = new DOMDocument();
        $sourceDoc->loadXML($sourceXml);
        $sourceXPath = new DOMXPath($sourceDoc);
        $sourceXPath->registerNamespace('w', self::WORD_NS);
        $sourceSectPr = $this->getLastSectionProperties($sourceXPath);

        if (!$templateSectPr) {
            return;
        }

        $imported = $sourceDoc->importNode($templateSectPr, true);

        if ($sourceSectPr) {
            $sourceSectPr->parentNode->replaceChild($imported, $sourceSectPr);
        } else {
            $body = $sourceXPath->query('/w:document/w:body')->item(0);
            if ($body) {
                $body->appendChild($imported);
            }
        }

        $outputZip->deleteName('word/document.xml');
        $outputZip->addFromString('word/document.xml', $sourceDoc->saveXML());
        $outputZip->deleteName('word/template-sectpr.xml');
    }

    /**
     * @param string[] $headerFooterFiles
     */
    private function mergeContentTypes(ZipArchive $templateZip, ZipArchive $outputZip, array $headerFooterFiles): void
    {
        if (empty($headerFooterFiles)) {
            return;
        }

        $contentTypesXml = $outputZip->getFromName('[Content_Types].xml');
        if ($contentTypesXml === false) {
            return;
        }

        $contentDoc = new DOMDocument();
        $contentDoc->loadXML($contentTypesXml);

        $existing = [];
        foreach ($contentDoc->getElementsByTagName('Override') as $override) {
            /** @var \DOMElement $override */
            $existing[$override->getAttribute('PartName')] = true;
        }

        foreach ($headerFooterFiles as $file) {
            $partName = '/' . $file;
            if (isset($existing[$partName])) {
                continue;
            }
            $override = $contentDoc->createElement('Override');
            $override->setAttribute('PartName', $partName);
            $override->setAttribute(
                'ContentType',
                strpos($file, 'header') !== false
                    ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml'
                    : 'application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml'
            );
            $contentDoc->documentElement->appendChild($override);
        }

        $outputZip->deleteName('[Content_Types].xml');
        $outputZip->addFromString('[Content_Types].xml', $contentDoc->saveXML());
    }

    private function nextRelationshipId(array $existing): string
    {
        $index = count($existing) + 1;
        while (isset($existing['rId' . $index])) {
            $index++;
        }

        return 'rId' . $index;
    }

    private function getLastSectionProperties(DOMXPath $xpath): ?\DOMElement
    {
        $nodes = $xpath->query('//w:sectPr');
        if ($nodes->length === 0) {
            return null;
        }

        return $nodes->item($nodes->length - 1);
    }
}
