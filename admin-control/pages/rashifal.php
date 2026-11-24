<?php
/*if (isset($_GET['id'])) {
    $action = "edit";

 */
    $id = 1;//(int) $_GET['id'];
    $row = $obj->getDataByField("r01rashifal", 'uin', $id);
/*} else {
    $action = "add";
}
 
 */

$rashi = array('mesh','brish','mithun','karkat','singha','kanya','tula','brishick','dhanu','makar','kumbha','min');
?>

<form method="post" action="?fol=actpages&amp;page=act_adedrashifal" enctype="multipart/form-data">
    <div class="row">
        <div class="col-sm-8 col-md-8  col-lg-9">
            <article class="module">
                <header>
                    <h2>Add Video</h2>
                </header>
                <section>
                    <div class="form-group">
                        <label>Tithi</label>
                        <textarea name="desc"  class="form-control"><?php if(isset($row)) echo $row['r01desc'] ?></textarea>
                    </div> 
                    
                    <?php foreach($rashi as $key=>$val): ?>
                    <div class="form-group">
                        <label><?php echo ucfirst($val); ?></label>
                        <textarea name="<?php echo $val; ?>"  class="form-control"><?php if(isset($row)) echo $row[$val] ?></textarea>
                    </div>                    
                    <?php endforeach; ?>
                    
                    
                    
                </section>
            </article>
            <button type="submit" name="btn_submit" class="btn margin-top btn-primary btn-lg btn-block">Publish</button>
        </div>
        
    </div>
</form>


