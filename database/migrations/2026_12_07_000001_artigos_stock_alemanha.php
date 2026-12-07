<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Artigos dos stocks da Alemanha (Lagerbestand 35110000, 51760002, 51760006 e 51760007, de 07/12/2026):
 * cria os que ainda não existem, pelo código (reference), com o nome em português e os nomes originais
 * na descrição. Os que já existem não são tocados (nem nome, nem stock). Os novos entram com stock 0.
 */
return new class extends Migration
{
    private function artigos(): array
    {
        // [código, nome em português, nomes originais]
        return [
            ['3210022700', 'Botão serrilhado laranja GN 676-21-M5-OR', 'DE: Rändelknopf GN 676-21-M5-OR | EN: Knurled knob'],
            ['4030068000', 'Fecho magnético 4 kg preto, ajustável', 'DE: Magnetschnäpper 4 KG schwarz einstellbar | EN: Magnetic door latch 4 KG black adjustable'],
            ['6730014400', 'Correia dentada Z92 HTD 276-3M-09', 'DE: Zahnriemen Z 92 HTD 276-3M-09 | EN: TOOTHED BELT Z 92 HTD 276-3M-09'],
            ['6760014500', 'Disco de proteção direito', 'DE: Schutzscheibe rechts 540 * 162 * 4 mm | EN: Protective glass right 540*162*4mm'],
            ['6760014900', 'Relé 24V', 'DE: Schutzscheibe 540mm x 137mm x 4mm | EN: Protective glass 540mm x 137mm x 4mm'],
            ['6760021500', 'Amortecedor / mola a gás', 'DE: Stossdämpfer / Gasfeder In 388mm Out 683 mm - 350N | EN: Shock absorber In 388mm Out 683 mm - 350N'],
            ['6760055100', 'Cabo CAN-Bus 1,80 m fêmea/macho', 'DE: KV Can-Bus 180m Buchse/Stift | EN: CC can-Bus 1.80 m socket/pin'],
            ['6760055400', 'Cabo CAN-Bus 0,5 m fêmea/macho', 'DE: KV Can-Bus 05 m Buchse/Stift | EN: CC can-Bus 0.5 m socket/pin'],
            ['6760058000', 'Placa para distribuição 24 V completa', 'DE: Platine f.Verteilung 24V kpl. best. | EN: Distribution PC-board 24V best.'],
            ['6764233900', 'Barreira de Luz', 'DE: TS/RS Lichtschranke f. Rollenbahnstück gerade | EN: TS Light barrier f. Roller conveyor straight'],
            ['6767022100', 'Amortecedor/mola a gás', 'DE: Stossdämpfer/Gasfeder IN 164mm Out 264mm - 260N | EN: Shock absorber IN 164mm Out 264mm - 260N'],
            ['6768253200', 'Cabo CAN-Bus 2,40 m fêmea/macho', 'DE: KV Can-Bus 240m Buchse/Stift | EN: CC can-Bus 2.40 m socket/pin'],
            ['6768258400', 'Cabo de alimentação 24 V 2,10 m', 'DE: KV Spannungsversorgung 24V 210m | EN: CC power supply 24 V 2.10 m'],
            ['6768258700', 'Cabo de alimentação 400 V 2,20 m', 'DE: KV Spannungsversorgung 400V 220m | EN: CC power supply 400 V 2.20 m'],
            ['6768355400', 'Cabo do motor de acionamento ASK Multisort 1,10 m', 'DE: KV ASK Multisort-Antriebsmotor 110m | EN: CC ASK Multisort drive motor 110m'],
            ['6768356604', 'Cabo de extensão de sensores 4,3 m', 'DE: KV Verlängerung Sensoren 43 m | EN: CC extension f. sensors 4.3 m'],
            ['6768451400', 'Sensor KV - Prensa indutiva', 'DE: KV Sensor - Induktiv-Presse HSM 200m | EN: Cable connection sensor Induktiv-Presse HSM 300m'],
            ['6768453800', 'Controlador CAN-Bus completo analógico 140 x 100 mm', 'DE: Can-Bus Controller kpl. best. Analog 140 x 100 mm | EN: Can-Bus Controller Analog 140 x 100 mm'],
            ['6768551703', 'Cabo CAN-Bus 1,00 m macho/macho', 'DE: KV Can-Bus 100m Stift/Stift | EN: CC can-Bus 1.00 m pin/pin'],
            ['6768554400', 'Cabo de extensão de sensores 5,0 m macho/fêmea', 'DE: KV Verlängerung Sensoren 50m Stecker/Buchse | EN: CC extension f. sensors 5.0 m plug/socket'],
            ['6768556700', 'Cabo ponte do contacto térmico', 'DE: KV Brücke Thermokontakt | EN: CC bridge thermal contact'],
            ['6768559100', 'Cabo de extensão de alimentação 400 V 4,0 m', 'DE: KV Verlängerung Netzzuleitung 400V/40m | EN: CC Extension mains supply line 400V/40m'],
            ['6768559900', 'Cabo adaptador Y dos sensores da mesa de garrafas', 'DE: KV Y-Adapter Sensoren Flaschentisch | EN: CC Y-adapter sensors Bottle table'],
            ['6768658900', 'Cabo CAN multisensor indutivo 0,50 m /J1', 'DE: KV Can Multi - Sensor Indukt. 050m /J1 | EN: CC CAN MULTI - SENSOR INDUCT. 0.50M /J1'],
            ['6768752700', 'Cabo de sensor M12x1 reto 4 pinos Molex Mini', 'DE: KV Sensorleitung M12x1 gerade 4 Pol.Molex mini | EN: CC sensor cable M12x1 straight 4-pin Molex'],
            ['6768752800', 'Cabo de sensor M12x1 reto 4 pinos 2,00 m Molex Mini-Fit', 'DE: KV Sensorleitung M12x1 gerade 4 Pol. /200m /Molex Mini Fit | EN: CC sensor cable M12x1 straight 4-pin /2.00 m /Molex Mini Fit'],
            ['6768753000', 'Cabo de sensor M12x1 reto 4 pinos 3,5 m Molex Mini-Fit', 'DE: KV Sensorleitung M12x1 gerade 4-pol. /35m / Molex Mini-Fit | EN: CC sensor cable M12x1 straight 4-pin /3.5 m /Molex Mini Fit'],
            ['6770012700', 'Tabuleiros', 'DE: Wanne | EN: Tray'],
            ['6780022200', 'Alavanca de acionamento completa', 'DE: Antriebshebel kpl. | EN: Drive lever cpl.'],
            ['6790022300', 'Fechadura de alavanca com cilindro Dirak, quadrado D 22,5 mm', 'DE: Zylinderhebelschloss Dirak Vierkant D 225mm | EN: Cylinder lever lock Dirak Square D 22.5mm'],
            ['6790022301', 'Chave quadrada 6 mm', 'DE: Schlüssel Vierkant 6mm | EN: Square spanner 6mm'],
            ['6790042600', 'Escova de limpeza para aceitação de garrafas', 'DE: Reinigungsbürste f.Fl.-Annahme Mohairbezug tauschbar | EN: cleaning brush for bottle accept'],
            ['6790042601', 'Capa de substituição para escova de limpeza', 'DE: Ersatzbezug f.Reinigungsbürste Mohair | EN: Replacement cover for cleaning brush'],
            ['6790052400', 'Cabo de alimentação 400 V 1,40 m', 'DE: KV Spannungsversorgung 400V 140m | EN: CC power supply 400 V 1.40 m'],
            ['6790081400', 'Prensa SafeCrush S 400 V montada', 'DE: Presse SafeCrush S 400 V mont | EN: Press Safe Crush S Mont. 400V basic press'],
            ['6790184900', 'Corrente sem fim 62 elos montada 08B-1 1/2x5/16"', 'DE: Kette Endlos 62 Glieder mont. 08B-1 1/2x5/16 Zoll | EN: Endless chain 62 links mounted 08B-1 1/2x5/16 inch'],
            ['6790370000', 'Prensa SafeCrush 400 V montada, com raspador curvo', 'DE: Presse SafeCrush 400 V mont. Abstreifer gebogen | EN: Compactor Safe Crush complete assembly'],
            ['6950002200', 'Proteção contra embate na zona dos pés (cabine de paletes)', 'DE: Rammschutz Fussbereich Palettenumhausung | EN: Foot protection for pallet housing'],
            ['6950073100', 'Flexisort', 'DE: Modulband endlos 5m x 1250mm Sonderprofil PF S4.1 FRT | EN: Belt endless 5m x 125.0 mm Special profile PF S4.1 FRT'],
            ['6950076700', 'Escova redonda completa.', 'DE: Rundbürste kpl. 125mm - mittig erhöht | EN: Roller brush with shaft 131mm'],
            ['6950076800', 'Correia transportadora contínua', 'DE: Transportband Endlos 110mm x 498mm +0/-2mm | EN: Conveyor belt endless 110mm x 498mm +0/-2mm'],
            ['6950373300', 'Motor esquerdo pré-montado com caixa de terminais à esquerda', 'DE: Motor links vorm. m. Klemmkasten links | EN: Motor pre-assembled left with terminal box left'],
            ['6950473300', 'Motor direito pré-montado, rotação à direita', 'DE: Motor rechts vorm. rechtsdrehend | EN: Righthand motor with terminal box clockwise turning'],
            ['6960002000', 'Tapete transportador 430,0 (+0/-2) x 100,0 mm', 'DE: Transportband 4300 +0/-2mm x 1000mm | EN: Conveyor belt 430.0 +0/-2mm x 100.0mm'],
            ['6960014500_G057', 'Grampo para saco', 'DE: Sackklemme | EN: Bag clamp'],
            ['6960054200', 'Motorredutor DC 24 V completo', 'DE: Getriebemotor DC 24V kpl. | EN: GEAR MOTOR DC 24V CPL.'],
            ['6960114600', 'Distribuidor de embalagens montado', 'DE: Gebindeverteiler mont. | EN: Container distributor mont.'],
            ['6960115000', 'Rotor montado do distribuidor de embalagens', 'DE: Rotor mont. Gebindeverteiler | EN: Rotor mount. Container distributor'],
            ['6960117500', 'Defletor do tapete esquerdo montado', 'DE: Bandabweiser links mont. | EN: HINGE DEFLECTOR LEFT MOUNTED'],
            ['6960317500', 'Defletor do tapete esquerdo/direito montado', 'DE: Bandabweiser li/re mont. | EN: Belt deflector left/right'],
            ['6970013600', 'Botão serrilhado azul GN 676-21-M5-BL', 'DE: Rändelknopf Blau GN 676-21-M5-BL | EN: Knurled knob blue GN 676-21-M5-BL'],
            ['6970046200', 'Correia redonda Ø6,0 mm x 318 mm', 'DE: Rundriemen D60mm D=60 * 318mm | EN: Round belt D6.0mm D=6.0 * 318mm'],
            ['6970046400', 'Roda dentada S4.1 Z10 PA, furo 18 mm', 'DE: Zahnrad S4.1 Z10 S4.1-Z10 SPR PA LG RD18MM | EN: Gear wheel S4.1 Z10 S4.1-Z10 SPR PA LG RD18MM'],
            ['6970056700', 'Cabo do circuito de segurança OSSD 1,5 m Molex Mini-Fit', 'DE: KV Sicherheitskreis OSSD 15m - Molex Mini-Fit | EN: CC safety circuit OSSD 1.5m - Molex Mini-Fit'],
            ['6970056900', 'Cabo do interruptor de segurança OSSD 1,5 m Molex Mini-Fit', 'DE: KV Sicherheitsschalter OSSD 15m Molex Mini-Fit | EN: CC OSSD safety switch 1.5m Molex Mini-Fit'],
            ['6970057300', 'Cabo de alimentação 230 V', 'DE: KV Spannungsversorgung 230V | EN: CC power supply 230 V'],
            ['6970057400', 'Cabo de alimentação 24 V 1,5 m', 'DE: KV Spannungsversorgung 24V 15m | EN: CC power supply 24 V 15 m'],
            ['6970057700', 'Cabo do circuito de segurança OSSD 3 m Molex Mini-Fit', 'DE: KV Sicherheitskreis OSSD 3m - Molex Mini-Fit | EN: CC safety circuit OSSD 3m - Molex Mini-Fit'],
            ['6970057900', 'Cabo do sensor indutivo 0,25 m', 'DE: KV Induktiver Sensor 025m | EN: CC Inductive sensor 025m'],
            ['6970058100', 'Cabo do botão de reset 1,3 m / 2,6 m', 'DE: KV Resettaster (Reset) 13m/26m | EN: CC reset button (reset) 1.3m/2.6m'],
            ['6970059300', 'Cabo do interruptor de segurança OSSD 3,0 m', 'DE: KV OSSD Sicherheitsschalter 30m | EN: CC OSSD safety switch 30m'],
            ['6970065700', 'Correia redonda Ø5,0 mm x 322 mm', 'DE: Rundriemen D50mm D=50 * 322mm | EN: Round belt D5.0mm D=5.0 * 322mm'],
            ['6970082100', 'Gancho para saco, preto', 'DE: Taschenhalter | EN: Bag hook black'],
            ['6970087600', 'Chumaceira de flange BPFL202 D15x22', 'DE: Flanschlager BPFL202 D15*22 | EN: flange bearing BPFL202 D15*22'],
            ['6970125600', 'Caixa de ligações DualSort 2.0', 'DE: Anschlusskasten Dualsort 2.0 | EN: Plenum box Dualsort 2.0'],
            ['6970126000', 'Caixa de ligações FlexiSort montada (DualSort 2.0)', 'DE: Anschlusskasten Flexisort mont Dualsort 2.0 | EN: Junction box f. FlexiSort ass. Dualsort 2.0'],
            ['6970126099', 'Caixa de ligações FlexiSort montada (DualSort 2.0) - variante 099', 'DE: Anschlusskasten Flexisort mont Dualsort 2.0 | EN: Junction box f. FlexiSort ass. Dualsort 2.0'],
            ['6970127100', 'Luz de sinalização amarela completa 1,10 m', 'DE: Meldeleuchte gelb kpl.mont. 110m | EN: Yellow indicator light cpl. 110m'],
            ['6970240000', 'Barreira de luz TS/RS', 'DE: TS/RS Lichtschranke | EN: .NV .NV'],
            ['6970334400', 'Kit de instalação para fixação ao chão', 'DE: Installationspaket Bodenbefest igung | EN: INSTALLATION tion'],
            ['6977241000', 'DESVIADOR DE CORREIA À DIREITA MONT.', 'DE: Bandabweiser rechts mont. Kugellager Ausführung | EN: Righthand belt deflector ball bearing version'],
            ['6977241300', 'DESVIADOR DE CORREIA À ESQUERDA MONT.', 'DE: Bandabweiser links mont. Kugellager Ausführung | EN: Lefthand belt deflector ball bearing version'],
            ['6978050600', 'Cabo de contentor cheio da prensa 2,00 m', 'DE: KV Behälter voll Presse 200m | EN: CC compactor full container 2.00 m'],
            ['6978051000', 'Cabo do interruptor de segurança OSSD 2 m Molex Mini-Fit', 'DE: KV Sicherheitsschalter OSSD 2m - Molex Mini-Fit | EN: CC OSSD safety switch 2m - Molex Mini-Fit'],
            ['6978051300', 'Cabo ponte X105', 'DE: KV Brücke X105 | EN: CC bridge X105'],
            ['6978051700', 'Cabo CAN-Bus do tapete de entrada de garrafas', 'DE: KV Can-Bus Flascheneinzugsband | EN: CC can-BUS'],
            ['6978055400', 'Cabo do sensor de tapete de entrada presente', 'DE: KV Sensor Einzugsba. vorhanden | EN: CC sensor retractable cable'],
            ['6978058600', 'Cabo do interruptor de segurança OSSD 2,6 m Molex Micro-Fit 5 pinos', 'DE: KV Sicherheitsschalter OSSD 26m - Molex Micro-Fit/5.polig | EN: CC SAFETY SWITCH OSSD 2.6M - MOLEX MICRO-FIT/5.POLE'],
            ['6978350400', 'Cabo J2', 'DE: KV J 2 | EN: CC J 2'],
            ['6990008700', 'RECIPIENTE DE RECOLHA', 'DE: Auffangbehälter | EN: Drip pan'],
            ['6990013300', 'Fechadura de trinco eletromecânica com abertura de emergência', 'DE: Fallenschloss elektromech. mit Notöffnung | EN: Electromechanical catch lock with emergency opening'],
            ['6990015100', 'Anel de inserção da entrada de garrafas', 'DE: Einwurfring | EN: Ring-shaped insert for bottle entry point'],
            ['6990018500_T001', 'Porta completa', 'DE: Tür kpl. | EN: DOOR KPL.'],
            ['6990018610', 'Película frontal superior RAL 9005, sem impressão', 'DE: Folie Front oben RAL 9005 / ohne Druck | EN: Foil front top RAL 9005'],
            ['6990026300', 'Suporte do acionamento montado', 'DE: Träger f. Antrieb mont. | EN: Support for drive mount'],
            ['6990039700', 'Ferramenta para abertura de emergência', 'DE: Werkzeug f. Notöffnung | EN: Tool for emergency opening'],
            ['6990050000', 'Impressora para recibos', 'DE: Drucker f. Quittungen Custom VKP80III | EN: Receipt printer Custom VKP80III'],
            ['6990051100', 'Cabo de alimentação da impressora', 'DE: KV Spannungsversorgung Drucker | EN: CC power supply f. printer'],
            ['6990052900', 'Cabo ASK alimentação/distribuição 24 V 2,0 m (cabine com remoção traseira)', 'DE: KV ASK Netversorg. - Vert. 24V 20M Umhausung Entnahme hint. | EN: CC ASK power supply - 24V 21M Enclosure rear removal'],
            ['6990055200', 'Cabo SUB-D fêmea/fêmea null-modem 1,00 m', 'DE: KV SUB-D Buchse/Buchse Nullmodem 100m | EN: CC SUB-D SOCKET/SOCKET NULLMODEM 1.00M'],
            ['6990055899', 'Controlador CAN-Bus programado (recondicionado)', 'DE: CAN-BUS Contr. programmiert Refurbished | EN: CAN-BUS Controller programmed Refurbished'],
            ['6990056000', 'Cabo de alimentação 24 V do ecrã 3,0 m', 'DE: KV Spannungsvers. 24V - Displ. 30m | EN: CC VOLTAGE SUPPLY 24V - DISPL. 30m'],
            ['6990056200', 'Cabo da placa de distribuição 24 V - Starlight 2,1 m', 'DE: KV Vert.Pla. 24V-Starlight 21m | EN: CC VERT.PLA. 24V-STARLIGHT 21m'],
            ['6990058000', 'Painel lateral esquerdo (KB)', 'DE: KB Seitenwand links | EN: KB Side panel left'],
            ['6990058500', 'Cabo de ligação à domótica 10 pinos Molex Mini-Fit', 'DE: KV Anschluss Hausautomation 10pol. Molex Minifit | EN: CC Home automation connection 10-pin Molex Minifit'],
            ['6990058600', 'Cabo de sinal 24 V com caixa 1 m, 10 pinos Molex Mini-Fit', 'DE: KV Meldung 24V inkl. Dose 1m / 10pol. Molex Minifit | EN: Cable 24V signal 1m / 10pol. Molex Minifit'],
            ['6990059700', 'Ecrã Iiyama 10" montado', 'DE: Display 10 Zoll INKL mont. Iiyama | EN: Display 10 Iiyama'],
            ['6990088300', 'Tapete transportador sem fim 1187 x 35 x 2 mm', 'DE: Transportband Endlos 1187mm-05% x 35mm x 2mm | EN: Conveyor belt Endless 1187mm-0.5% x 35mm x 2mm'],
            ['6990102800', 'Balança montada', 'DE: Waage mont. | EN: Scales'],
            ['6990107000', 'PC completo montado (rede)', 'DE: PC kpl. montiert Netzwerk | EN: PC completely assembled Network'],
            ['6990110600', 'Junction Box RVM 2020', 'DE: Anschlusskasten RVM 2020 | EN: Junction box RVM 2020'],
            ['6990110900', 'CORREIA DE ENTRADA LONGA MONT.', 'DE: Einzugsband lang mont. | EN: LONG INFEED CONVEYOR MOUNT.'],
            ['6990111100', 'RECEPÇÃO MOTOR DIANTEIRO.', 'DE: Aufnahme Antrieb vorm. | EN: DRIVE MOUNT PRE-ASSEMB.'],
            ['6990111300', 'REDUÇÃO DE RECEPÇÃO DIANTEIRA', 'DE: Aufnahme Umlenkung vorm. | EN: DEFLECTOR MOUNT PRE-ASSEMB.'],
            ['6990111600', 'TRAVA DIANTEIRO.', 'DE: Arretierung vorm. | EN: LOCKING MECHANISM PRE-ASSEMB.'],
            ['6990137000', 'Caixa de terminais montada', 'DE: Anschlusskasten mont. | EN: Terminal box mount.'],
            ['6990159700', 'Ecrã Iiyama montado', 'DE: Display mont. iiyama | EN: DISPLAY MONT. iiyama'],
            ['6990175000', 'Sensor de metal 2 inferior montado I1QA002 (preto)', 'DE: Metallsensor 2 unten mont. I1QA002 (Schwarz) | EN: Metal sensor 2 mounted bottom I1QA002 (black)'],
            ['6990175100', 'SiEye montado CM5680SR (vermelho)', 'DE: SiEye mont. CM5680SR (Rot) | EN: SiEye mount. CM5680SR (Red)'],
            ['6990202100', 'Câmara de garrafas completa', 'DE: Flaschenkamera kpl. | EN: Bottle camera complete'],
            ['6990232900', 'Espelho montado', 'DE: Spiegel mont. | EN: MIRROR ASSEMBLY'],
            ['6990273400', 'Tapete de entrada ECO montado, e=2 mm', 'DE: Einzugsband ECO mont. t=2mm | EN: ECO feed belt mounted. t=2mm'],
            ['6990275000', 'Sensor de metal 1 esquerdo montado I1QA002 (preto)', 'DE: Metallsensor 1 links mont. I1QA002 (Schwarz) | EN: Metal sensor 1 mounted left I1QA002 (black)'],
            ['6990411000', 'Correia de tração curta montada t=2 mm', 'DE: Einzugsband Kurz Mont. t=2mm | EN: FEED BELT SMALL ASSEMB.'],
            ['6990411200', 'Suporte do motor pré-montado', 'DE: Motorträger vorm. | EN: MOTOR SUPPORT IN FRONT'],
            ['6995050100', 'Display 10.1', 'DE: RS Display 101 | EN: RS Display 10.1'],
            ['6997014800', 'Correia transportadora contínua', 'DE: Transportband Endlos 1025mm-05% x 35mm x 2mm | EN: Conveyor belt Endless 1025mm-05% x 35mm x 2mm'],
            ['6997018300', 'Prensa HSM 400 V, compactador de latas', 'DE: Presse HSM 400 V Dosenkompaktor | EN: Press HSM 400V Can compactor'],
            ['6997020000', 'Fole', 'DE: Blasebalg | EN: Bellows'],
            ['6997050200', 'Cabo de cabine cheia direita 1,35 m (ASK)', 'DE: KV Umh. voll rechts 135m - AS | EN: CC full right enclosure 1.35m'],
            ['6997050300', 'Cabo de cabine cheia esquerda 1,3 m (ASK)', 'DE: KV Umh. voll links 13m - ASK | EN: CC full left surround 1.3m -'],
            ['6997050400', 'Cabo de cabine presente esquerda 2,9 m (ASK)', 'DE: KV Umh.vorh.links 29m-ASK | EN: CC Circumference full 2.9m-ASK'],
            ['6997050500', 'Cabo de sensor M12x1 reto 4 pinos 3,00 m Molex Mini-Fit', 'DE: KV Sensorleitung M12x1 gerade 4 Pol. /300m /Molex Mini Fit | EN: CC sensor cable M12x1 straight 4-pin /3.00 m /Molex Mini Fit'],
            ['6997050600', 'Cabo antirroubo LS1 0,65 m J2 (ASK)', 'DE: KV Diebstahl LS1 065m J2 - AS | EN: CC anti-theft LS1 0.65m J2 -'],
            ['6997050700', 'Cabo antirroubo LS2 0,65 m J3 (ASK)', 'DE: KV Diebstahl LS2 065m J3 - AS | EN: CC theft LS2 0.65m J3 - AS'],
            ['6997051000', 'Cabo de extensão de alimentação (IEC) 1,8 m', 'DE: KV Verläng. Kaltgerä. 18m | EN: CC Extend. Cold device 1.8m'],
            ['6997051100', 'Cabo da luz de sinalização - CAN FL', 'DE: KV Meldeleuchte - Can FL | EN: CC Indicator lamp - Can FL'],
            ['6997051200', 'Cabo do botão de reset - ASK X20', 'DE: KV Resettaster - ASK X20 | EN: CC Reset button - ASK X20'],
            ['6997051300', 'Cabo do distribuidor de embalagens direito X31', 'DE: KV Gebindevert. Rechts X31 | EN: CC container invert. Right X31'],
            ['6997051400', 'Cabo do distribuidor de embalagens esquerdo X32', 'DE: KV Gebindevert. Links X32 | EN: CC container invert. Left X32'],
            ['6997051500', 'Cabo do motor do tapete do desviador - ASK X34', 'DE: KV Bandmotor Weiche-ASK X34 | EN: CC belt motor switch-ASK X34'],
            ['6997051700', 'Cabo da fechadura eletrónica 2,2 m', 'DE: KV Elektronische Schloss 22m | EN: CC Electronic lock 2.2m'],
            ['6997052400', 'Caixa de ligações SiCompact 2020', 'DE: Anschlusskasten SiCompact 2020 | EN: Connection box SiCompact 2020'],
            ['6997055900', 'Ecrã Iiyama 10" com touch', 'DE: Display Iiyama 10 Zoll inkl. Touch | EN: Display Iiyama 10 inch incl. touch'],
            ['6997150100', 'Ecrã pré-montado', 'DE: Display vorm. | EN: DISPLAY VORM.'],
            ['6997156400', 'Ecrã pré-montado Mikka Outdoor', 'DE: Display vorm. Mikka Outdoor | EN: DISPLAY VORM. Mikka Outdoor'],
            ['6997206400', 'Moldura adaptadora TS MLS montada, com suporte do scanner', 'DE: TS Adapterrahmen MLS mont. Adapterrahmen + Halter Scanner | EN: Adapter frame MLS mount. Adapter frame + scanner holder'],
            ['6998060100', 'Controlador CAN-Bus programado com modo de poupança de energia', 'DE: CAN-BUS Contr. programmiert mit Energiesparmodus | EN: CAN-BUS Controller programmed mit Energiesparmodus'],
            ['9850603120', 'KV USB (conector A -> mini USB)', 'DE: KV USB (Stecker A -> Mini USB) 300cm schraubbar 2 Ferrit | EN: CC USB (plug A -> mini USB) 300cm screwable 2 ferrite'],
            ['9850603144', 'Cabo USB A-B 3,0 m com 2 ferrites, blindado', 'DE: KV USB (Stecker A ->Stecker B) 300cm/2 Ferrit flächig abgesch | EN: CC USB (plug A -> plug B) 300cm/2 ferrite panelmount'],
            ['9850603201', 'Cabo de monitor KV HDMI-DVI 1.8M', 'DE: KV Monitorkabel HDMI-DVI 19Pol.(18+1)/1.80m/Steck-Steck | EN: CC monitor cable HDMI - DVI 19-pin(18+1)/1.80m/male-to-mal'],
            ['9850603202', 'Cabo de monitor KV HDMI-DVI', 'DE: KV Monitorkabel HDMI-DVI 19 polig/18+1 | EN: CC monitor cable HDMI - DVI 19-pin/18+1'],
            ['9850678619', 'Cabo de patch Cat.6A', 'DE: Patch Leitung Cat.6A 15m schwarz | EN: Patch cable Cat.6A 1.5m black'],
            ['9850678620', 'Cabo de patch Cat.6A', 'DE: Patch Leitung Cat.6A 15m Magenta | EN: Patch cable Cat.6A 1.5m magenta'],
            ['9851406525', 'Botão 1-comutador Snap-In', 'DE: Taster 1-Wechsler Snap-In 10A/250V | EN: Push button 10A/250V'],
            ['9851429029', 'Interruptor basculante Snap-In 2 pólos', 'DE: Wippschalter bel.Snap-In 2 pol 16A 250V 63 * 08 Ausschalter | EN: Rocker switch illuminated 2-pin'],
            ['9851443062', 'Interruptor de segurança', 'DE: Sicherheitsschalter Berührungslos Adam Ossd | EN: Safety switch contactless Berührungslos Adam Ossd'],
            ['9851443063', 'Acionador para interruptor SI', 'DE: Betätiger f. SI.-Schalter General Code EVA Ossd | EN: Actuator for safety switch General Code EVA Ossd'],
            ['9851443091', 'Interruptor de segurança sem contacto', 'DE: Sicherheitsschalter Berühr.los Adam OSSD 5polig | EN: Safety switch contact-free Adam OSSD 5-pole'],
            ['9851833733', 'Adaptador SUB-D 9 pinos fêmea/fêmea', 'DE: Buchsenleiste 229 SUB-D Adapter 9 Pol. Buchse/Buchse | EN: Socket connector 2.29 SUB-D Adapter 9 Pol. Socket/socket'],
            ['9852102002', 'Fusível de vidro DIN 41571/2 2,00 A semi-retardado', 'DE: G-Sicherungseinsatz DIN 41571/2 /2.00 A Mittelträg | EN: G-SICHERUNGSEINSATZ DIN 41571/2 /2.00 A MITTELTRÄG'],
            ['9852531907', 'Relé de impressão 24 V 1 comutador', 'DE: Print-Relais 24V 1 Wechsler 16A DC | EN: Print relay 24V 16A DC'],
            ['9852531912', 'Relé impresso 230 V 2 comutadores', 'DE: Print-Relais 230V 2 Wechsler 8A AC | EN: Print-Relay 230V 8A AC 8A AC'],
            ['9852531927', 'Relé impresso 3 fechadores', 'DE: Print-Relais 3 Schließer 24V DC 16A 3 Polig | EN: Relay 16A 24 V DC Spule 24 V DC'],
            ['9852559805', 'Relé impresso 24 V 2 comutadores', 'DE: Print-Relais 24V 2 Wechsler 10A DC | EN: Print-relais 24V 2 changer 10A DC'],
            ['9852559806', 'Relé impresso 24 V CC 3 comutadores', 'DE: Print-Relais 24V DC 3 Wechsler 10 A | EN: Print-relais 24V DC 3 changer 10 A'],
            ['9852560025', 'Bloco de contacto auxiliar CA4-01K (1 NF)', 'DE: Hilfsschalterblock CA4-01K / 1 ÖFFNER | EN: Auxiliary switch block CA4-01K / 1 NC CONTACT'],
            ['9852570010', 'Contacto de potência', 'DE: Leistungsschütz AF12Z-30-01K-21 /24VDC | EN: Power contactor AF12Z-30-01K-21 /24VDC'],
            ['9852570011', 'Contacto de potência', 'DE: Leistungsschütz AF16Z-30-01K-21 /24VDC /75w | EN: Power contactor AF16Z-30-01K-21 /24VDC /7.5w'],
            ['9852570012', 'Contacto de potência', 'DE: Leistungsschütz AF16Z-30-01K-23 /230VAC /75KW | EN: Power contactor AF16Z-30-01K-23 /230VAC /7.5KW'],
            ['9852628819', 'Bateria', 'DE: Batterie 12V/ 23AH f.USV | EN: Battery 12VDC'],
            ['9852628827', 'Bateria 12V', 'DE: Akku 12 V 72AH 151 * 65 * 94/100mm | EN: BATTERY 12 V 72AH 151 * 65 * 94/100MM'],
            ['9853100006', 'Célula de carga Mettler-Toledo 50 kg', 'DE: Wägezelle Mettler-Toledo 50kg Fla. | EN: Mettler-Toledo load cell 50kg Fla.'],
            ['9855500089', 'KV USB (conector A ->conector B)', 'DE: KV USB (Stecker A ->Stecker B) 200cm/2 Ferrit flächig abgesch | EN: CC USB (plug A -> plug B) 200cm/2 ferrite flat cut'],
            ['9855500699', 'Leitor de código de barras BCR-2020', 'DE: BCR-Einheit Barcode ohne SZ BCR-2020 | EN: BCR unit Barcode without SZ BCR-2020'],
            ['9855532603', 'Barreira fotoelétrica', 'DE: Lichtschranke Reflexlicht selbstnachstellend | EN: Light bar - reflected light self-adjusting'],
            ['9855533101', 'Refletor para barreira de luz 750x536x95 mm / TKS 50x50', 'DE: Reflektor f.Reflexionslichtsch 750*536*95 mm / TKS 50x50 | EN: Reflector 750*536*95 mm / TKS 50x50'],
            ['9855535200', 'Barreira de luz reflexiva 0-6 m', 'DE: Lichtschranke Reflexlicht 0..6m | EN: Light barrier reflected light 0..6M'],
            ['9855543030', 'Sensor de proximidade ultrassónico M30x1, ajustado a 20 cm (PET)', 'DE: Näherungsschalter Ultraschall M30x1 eingest. 20cm PET | EN: Proximity switch Ultrasonic M30x1 set 20cm PET'],
            ['9855549308', 'Reflector for light barrier', 'DE: Reflektor f.Reflexionslichtsch RR34SM/D34*9mm/ GEW.M5*95 | EN: Reflector for light barrier RR34SM/D34*9mm/ GEW.M5*9.5'],
            ['9855590229', 'Placa de rede PCI Express', 'DE: Netzwerkkarte PCI Express | EN: PCI Express network card'],
            ['9855590255', 'Acoplador RJ45-RJ45 1:1 CAT 5E com clip', 'DE: Buchsenl RJ45-RJ45 Adapter 1:1 CAT 5E Modular Kupplung m Clip | EN: Female connector RJ45-RJ45 adapter CAT 5E modular coupl.'],
            ['9855590272', 'Placa PCI Express 2X USB 3.0', 'DE: PCI Express Karte 2X USB 3.0 | EN: PCI Express card 2X USB 3.0'],
            ['9855590295', 'Disco SSD 256 GB 2,5" Smart Modular CS110', 'DE: Festplatte 256GB 25\'\' SSD Smart Modular CS110 | EN: Hard disk 256GB 2.5\'\' SSD SMART MODULAR CS110'],
            ['9855596298', 'Disco SSD 240 GB 2,5" Flexon', 'DE: Festplatte 240GB 25\'\' SSD Flexon | EN: Hard disk 240GB 2.5\'\' SSD Flexon'],
            ['9980011969', 'Limpa-vidros em spray 500 ml', 'DE: Reiniger Glasreiniger Sprühflasche 500ML | EN: Cleaner Glass Cleaner Spray bottle 500ML'],
            ['9980020506', 'Caneta de limpeza para cabeça de impressão', 'DE: Reinigungsstift für Druckkopf | EN: Cleaning pen for print head'],
            ['9990015300', 'Aparafusadora a bateria Metabo BS 18 L BL Q', 'DE: Akku Bohrschrauber Metabo BS 18 L BL Q | EN: Cordless drill driver Metabo BS 18 L BL Q'],
        ];
    }

    public function up(): void
    {
        $existentes = DB::table('items')->pluck('reference')->map(fn ($r) => trim((string) $r))->flip();
        $agora = now();
        $temUnidade = Schema::hasColumn('items', 'unit');
        $novos = [];

        foreach ($this->artigos() as [$codigo, $nome, $descricao]) {
            if (isset($existentes[$codigo])) {
                continue;
            }
            $novos[] = [
                'reference' => $codigo,
                'name' => $nome,
                'description' => $descricao,
                'warehouse_stock' => 0,
                'minimum_stock' => 0,
                'is_active' => true,
                'created_at' => $agora,
                'updated_at' => $agora,
            ] + ($temUnidade ? ['unit' => 'un'] : []);
            $existentes[$codigo] = true;
        }

        foreach (array_chunk($novos, 100) as $bloco) {
            DB::table('items')->insert($bloco);
        }
    }

    public function down(): void
    {
        // Só apaga os criados por esta migração que nunca tiveram movimentos nem stock
        $codigos = array_column($this->artigos(), 0);
        $descricoes = array_column($this->artigos(), 2);
        DB::table('items')
            ->whereIn('reference', $codigos)
            ->whereIn('description', $descricoes)
            ->where('warehouse_stock', 0)
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('stock_movements')->whereColumn('stock_movements.item_id', 'items.id'))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('technician_item_stocks')->whereColumn('technician_item_stocks.item_id', 'items.id'))
            ->delete();
    }
};
