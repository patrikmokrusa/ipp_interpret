Implementační dokumentace k 2. úloze do IPP 2024/2025
Jméno a příjmení: Patrik Mokruša
Login: xmokrup00

# Dokumentace

## Přehled

Interpret interpretuje kód SOL ve třech hlavních fázích, které jsou vyobrazeny v driver kódu v `Interpreter.php`:

1) Inicializace vestavěných tříd a metod za pomocí `Initilazer.php`.

2) Generování interní reprezentace uživatelského zdrojového kódu za použití `Generator.php` a interně `Evaluator.php`.

3) Vytvoření objektu třídy `Main` a zavolání samotné metody `run`.

## UML třídní diagram

V následujícím diagramu jsem se snažil vyjádřit vnitřní konstrukci mé implementace. V sekcích níže jsou jednotlivé bloky diagramu popsány slovně.

![uml](uml_interpret.jpg)

## Reprezentace třídy

Samotné třídy jsou reprezentovány jako abstrakce v souboru `ClassDefinition.php`.

Slouží jako datové typy, které uchovávají jmého třídy, odkaz na rodiče a odkazy na Bloky metod.

Dále umí tato reprezentace třídy obsloužit přijetí zprávy tím, že naklonuje instanci Bloku zvolené metody a zavolá `instanceBlokuMetody->executeInstructions(predanne parametry);` na tuto kopii.

## Reprezentace instance

Třída `ClassInstance.php` reprezentuje instanci třídy `ClassDefinition`.

V mojí reprezentaci instance třídy se uchovává odkaz na samotnou `ClassDefinition`, seznam s atributy a u instancí Bloku se využíva i seznamů pro instrukce při runtimu.

Nejdůležitější metodou je `executeInstructions()`, která provede příkazy v seznamu instrukcí.

## Inicializace vestavěnnych tříd

Tato inicializece se nacháze v souboru `Initializer.php`.

Initilazer vytvoří všechny `ClassDefinition` pro vestavěnné třídy, které ve svém atributu uchovává a posléze všem definicím přidá do metod instance Bloků (ke klonování) s implementací ve formě `callable` funkce.

Dále v sobě uchovává `ClassInstance` jedináčků (nil, false, ...).

## Generování tříd ze zdrojového kódu

Generování tříd pro uživatelské třídy probíhá v `Generator.php`.

Samotná třída procházi DOMDocument ze shora dolů a rekurzivně generuje `ClassDefinition` pro uživatelské třídy.

Samotné přiřazení generuje pomocí vytvoření a předání zbytku DOMDocumentu instanci `Evaluator` pro každé přiřazení, které po posléze uchovává v seznamu instrukcí instance Bloku funkce, ve které se právě nachází a která posléze bude uchovávána s ostatními definicemi určená ke klonování při volání danné metody.

## Vyhodnocování příkazů přiřazení

Reprezentace přiřazení je v `Evaluator.php`.

`Evaluator` v sobě uchovává předanný DOMDocument, který při zavolání metody `run()` začne procházet a rovnou vykonnávat. Evaluátory se uchovávají v instancích Bloků v atributu se seznamem instukcí.

Dále v sobě uchovává, informace o `ClassDefinition` všech tříd a `ClassInctance` pro self.

Kód se vykonnává tím způsobem, že se prochází DOMDocument rekurzivné shora dolů.

Zajímavé metody při vykonnávání jsou:

- `run()`, kde začne `Evaluator` procházet svůj kus DOMDocumentu a postupně ho vykonnává. 

- `createLiteral()`, kde vrací instanci danného literálu.

- `evalSend()`, kde volá volá metodu přes `ClassInstance`.