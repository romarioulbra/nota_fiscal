<?php

declare(strict_types=1);

/**
 * Configurações Oficiais SEFAZ-TO (Estado do Tocantins - cUF 17)
 * Autorizador: SVRS (Sefaz Virtual do Rio Grande do Sul) para NF-e 4.00 e NFC-e 4.00
 * QR Code e Consulta Chave NFC-e: Portal SEFAZ-TO
 */
return [
    'uf' => 'TO',
    'cUF' => '17',
    'versao' => '4.00',
    'versao_qrcode' => '2',
    'autorizador' => 'SVRS',

    'endpoints' => [
        // Modelo 55 - NF-e
        '55' => [
            // 2 = Homologação
            '2' => [
                'NFeStatusServico4'    => 'https://nfe-homologacao.svrs.rs.gov.br/ws/NfeStatusServico/NFeStatusServico4.asmx',
                'NFeAutorizacao4'      => 'https://nfe-homologacao.svrs.rs.gov.br/ws/NfeAutorizacao/NFeAutorizacao4.asmx',
                'NFeRetAutorizacao4'   => 'https://nfe-homologacao.svrs.rs.gov.br/ws/NfeRetAutorizacao/NFeRetAutorizacao4.asmx',
                'NFeConsultaProtocolo4'=> 'https://nfe-homologacao.svrs.rs.gov.br/ws/NfeConsulta/NFeConsulta4.asmx',
                'NFeInutilizacao4'     => 'https://nfe-homologacao.svrs.rs.gov.br/ws/nfeinutilizacao/nfeinutilizacao4.asmx',
                'RecepcaoEvento4'      => 'https://nfe-homologacao.svrs.rs.gov.br/ws/recepcaoevento/recepcaoevento4.asmx',
            ],
            // 1 = Produção
            '1' => [
                'NFeStatusServico4'    => 'https://nfe.svrs.rs.gov.br/ws/NfeStatusServico/NFeStatusServico4.asmx',
                'NFeAutorizacao4'      => 'https://nfe.svrs.rs.gov.br/ws/NfeAutorizacao/NFeAutorizacao4.asmx',
                'NFeRetAutorizacao4'   => 'https://nfe.svrs.rs.gov.br/ws/NfeRetAutorizacao/NFeRetAutorizacao4.asmx',
                'NFeConsultaProtocolo4'=> 'https://nfe.svrs.rs.gov.br/ws/NfeConsulta/NFeConsulta4.asmx',
                'NFeInutilizacao4'     => 'https://nfe.svrs.rs.gov.br/ws/nfeinutilizacao/nfeinutilizacao4.asmx',
                'RecepcaoEvento4'      => 'https://nfe.svrs.rs.gov.br/ws/recepcaoevento/recepcaoevento4.asmx',
            ],
        ],
        // Modelo 65 - NFC-e
        '65' => [
            // 2 = Homologação
            '2' => [
                'NFeStatusServico4'    => 'https://nfce-homologacao.svrs.rs.gov.br/ws/NfeStatusServico/NFeStatusServico4.asmx',
                'NFeAutorizacao4'      => 'https://nfce-homologacao.svrs.rs.gov.br/ws/NfeAutorizacao/NFeAutorizacao4.asmx',
                'NFeRetAutorizacao4'   => 'https://nfce-homologacao.svrs.rs.gov.br/ws/NfeRetAutorizacao/NFeRetAutorizacao4.asmx',
                'NFeConsultaProtocolo4'=> 'https://nfce-homologacao.svrs.rs.gov.br/ws/NfeConsulta/NFeConsulta4.asmx',
                'NFeInutilizacao4'     => 'https://nfce-homologacao.svrs.rs.gov.br/ws/nfeinutilizacao/nfeinutilizacao4.asmx',
                'RecepcaoEvento4'      => 'https://nfce-homologacao.svrs.rs.gov.br/ws/recepcaoevento/recepcaoevento4.asmx',
                'urlChave'             => 'http://homologacao.sefaz.to.gov.br/nfce/consulta',
                'urlQRCode'            => 'http://homologacao.sefaz.to.gov.br/nfce/qrcode',
            ],
            // 1 = Produção
            '1' => [
                'NFeStatusServico4'    => 'https://nfce.svrs.rs.gov.br/ws/NfeStatusServico/NFeStatusServico4.asmx',
                'NFeAutorizacao4'      => 'https://nfce.svrs.rs.gov.br/ws/NfeAutorizacao/NFeAutorizacao4.asmx',
                'NFeRetAutorizacao4'   => 'https://nfce.svrs.rs.gov.br/ws/NfeRetAutorizacao/NFeRetAutorizacao4.asmx',
                'NFeConsultaProtocolo4'=> 'https://nfce.svrs.rs.gov.br/ws/NfeConsulta/NFeConsulta4.asmx',
                'NFeInutilizacao4'     => 'https://nfce.svrs.rs.gov.br/ws/nfeinutilizacao/nfeinutilizacao4.asmx',
                'RecepcaoEvento4'      => 'https://nfce.svrs.rs.gov.br/ws/recepcaoevento/recepcaoevento4.asmx',
                'urlChave'             => 'http://www.sefaz.to.gov.br/nfce/consulta',
                'urlQRCode'            => 'http://www.sefaz.to.gov.br/nfce/qrcode',
            ],
        ],
    ],

    // Principais municípios do Tocantins (Código IBGE -> Nome)
    'municipios_to' => [
        '1721000' => 'Palmas',
        '1702109' => 'Araguaína',
        '1709500' => 'Gurupi',
        '1718204' => 'Porto Nacional',
        '1716109' => 'Paraíso do Tocantins',
        '1705508' => 'Colinas do Tocantins',
        '1709302' => 'Guaraí',
        '1721208' => 'Tocantinópolis',
        '1702208' => 'Araguatins',
        '1707009' => 'Dianópolis',
        '1713205' => 'Miracema do Tocantins',
        '1716604' => 'Pedro Afonso',
    ],

    // Tabela de códigos UF IBGE
    'codigos_uf' => [
        'RO' => '11', 'AC' => '12', 'AM' => '13', 'RR' => '14', 'PA' => '15', 'AP' => '16', 'TO' => '17',
        'MA' => '21', 'PI' => '22', 'CE' => '23', 'RN' => '24', 'PB' => '25', 'PE' => '26', 'AL' => '27',
        'SE' => '28', 'BA' => '29', 'MG' => '31', 'ES' => '32', 'RJ' => '33', 'SP' => '35', 'PR' => '41',
        'SC' => '42', 'RS' => '43', 'MS' => '50', 'MT' => '51', 'GO' => '52', 'DF' => '53',
    ],
];
