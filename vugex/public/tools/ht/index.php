<html>
  <head>
    <title>HTML SPAM Creator</title>
    <style>
      body {
        margin: 0;
        padding: 0;
      }

      #mainForm {
        width: 100%;
        margin: 40px auto;
        background: #F0F0F0;
        padding: 30px 0 20px 0;
        border-top: 1px solid #CCC;
        border-bottom: 1px solid #CCC;
      }
      #mainForm label {
        width: 30%;
        display: inline-block;
        text-align: right;
        padding-right: 10px;
      }
      #mainForm input[type=text] {
        width: 55%;
        margin: 5px 0;
        padding: 8px 10px;
      }

      input[type=button], input[type=submit] {
        color: #fff !important;
        background: #60a3bc;
        padding: 10px 20px;
        border-radius: 4px;
        display: inline-block;
        border: none;
        margin: 10px 10px 14px 10px;
        font-size: 1.2em;
        cursor: pointer;
      }
    </style>
  </head>
  <body>
<?php if(empty($_POST)): ?>
    <form id="mainForm" method="POST" action="index.php">
      <label for="VALUE_01">Subject:</label>
      <input type="text" name="VALUE_01" /><br />

      <label for="VALUE_02">Offer Link:</label>
      <input type="text" name="VALUE_02" value="https://[placeholder1]/[url]"/><br />

      <label for="VALUE_05">Offer Unsubscribe Link:</label>
      <input type="text" name="VALUE_05" value="https://[placeholder1]/[unsub]"/><br />

      <label for="VALUE_03">Offer Image:</label>
      <input type="text" name="VALUE_03" /><br />

      <label for="VALUE_04">Unsubscribe Image:</label>
      <input type="text" name="VALUE_04" /><br />

      <label for="VALUE_06">Open Image:</label>
      <input type="text" name="VALUE_06" value="https://[placeholder1]/[open]"/><br /><br />

      <label for="submit"></label>
      <input type="submit" value="SUBMIT" name="submit">
    </form>

<?php 


else: 

$i1 = $_POST['VALUE_03'];
$i2 = $_POST['VALUE_04'];
$i3 = $_POST['VALUE_06'];

$https1 = explode(":",$i1);
$https2 = explode(":",$i2);
$https3 = explode(":",$i3);

?>

    <div style="background: #EEE; border-bottom: 1px solid #CCC; width:100%; position: relative; height: 60px;">
      <input id="backButton" type="button" value="? BACK" style="position: absolute; left: 0;" />
      <input id="copyButton" type="button" value="COPY HTML" style="position: absolute; right: 0;" />
      <div style="text-align: center; font-size: 1.3em;padding-top: 19px; color:#595959; font-family: Arial;">PREVIEW</div>
    </div>

    <iframe src="about:blank" id="preview" style="border: none;width:100%;"></iframe>

    <script type="text/javascript">
      var value3Image = new Image();
      var value4Image = new Image();
      var imagesLoaded = 0;

      function onload() {
        imagesLoaded += 1;
        if (imagesLoaded < 2) {
          return;
        }

                  var html = `<html>
<center>

<a href="<?php echo $_POST['VALUE_02']; ?>">

<h3><font color="#008000" size="6"><?php echo $_POST['VALUE_01']; ?></font></h3></a>

<p style="text-align: center;"><a href="<?php echo $_POST['VALUE_02']; ?>">
<img border="0" src="<?php echo $_POST['VALUE_03']; ?>"  alt="" style="visibility: hidden" hidden height="0">
<img border="0" src="<?php echo $https1[1]; ?>" alt="">
</a></p>

<p style="text-align: center;"><a href="<?php echo $_POST['VALUE_05']; ?>">
<img border="0" src="<?php echo $_POST['VALUE_04']; ?>" alt="" style="visibility: hidden" hidden height="0">
<img border="0" src="<?php echo $https2[1]; ?>"  alt="">
</a></p>

<p style="text-align: center;"><a href="">
<img border="0" src="<?php echo $_POST['VALUE_06']; ?>"  style="width:1px; height: 1px;">
<img border="0" src="<?php echo $https3[1]; ?>"  style="width:1px; height: 1px;">
</a></p>

<img src="<?php echo $_POST['VALUE_06']; ?>" style="width:1px; height: 1px;">

<span style="color:#888;font-size:11px;font-family:verdana;display:block;text-align:center;margin-top:10px">
click <a href="https://[placeholder1]/[optout]">here</a> to remove yourself from our emails list</span>

</html>

          `;

         var preview = document.getElementById('preview');
         var doc = preview.contentWindow.document;
         doc.open();
         doc.write(html);
         doc.close();

         // fit to height
         var iframeWin = preview.contentWindow || preview.contentDocument.parentWindow;
         if (iframeWin.document.body) {
            preview.height = iframeWin.document.documentElement.scrollHeight || iframeWin.document.body.scrollHeight;
         }

         document.getElementById('backButton').addEventListener('click', function(event) {
           window.history.back();
         });

         document.getElementById('copyButton').addEventListener('click', function(event) {
           var textarea = document.createElement("textarea");
           textarea.style.display = 'none;';
           document.body.appendChild(textarea);
           textarea.value = html;
           textarea.select();
           document.execCommand("copy");
           document.body.removeChild(textarea);

           // var prevValue = this.value;
           // var t = this;
           // this.value = 'HTML COPIED!';
           // //this.setAttribute('disabled', 'disabled');
           // setTimeout(function() {
           //   t.value = prevValue;
           //   //t.removeAttribute('disabled');
           // }, 2000);
         });
      }

      value3Image.src = "<?php echo $_POST['VALUE_03']; ?>";
      value3Image.onload = onload;

      value4Image.src = "<?php echo $_POST['VALUE_04']; ?>";
      value4Image.onload =  onload;
    </script>
<?php endif; ?>
  </body>
</html>
