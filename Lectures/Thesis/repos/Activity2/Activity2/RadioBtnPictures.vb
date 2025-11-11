Public Class RadioBtnPictures
    Private Sub RadioButton1_CheckedChanged(sender As Object, e As EventArgs) Handles RadioButton1.CheckedChanged
        PictureBox1.Image = Image.FromFile("C:\Users\PC\Desktop\RadioBtnPicture\TaylorSwift.png")
    End Sub

    Private Sub RadioButton2_CheckedChanged(sender As Object, e As EventArgs) Handles RadioButton2.CheckedChanged
        PictureBox1.Image = Image.FromFile("C:\Users\PC\Desktop\RadioBtnPicture\EdSheeran.jpg")
    End Sub

    Private Sub RadioButton3_CheckedChanged(sender As Object, e As EventArgs) Handles RadioButton3.CheckedChanged
        PictureBox1.Image = Image.FromFile("C:\Users\PC\Desktop\RadioBtnPicture\SelenaGomez.jpg")
    End Sub

    Private Sub RadioButton4_CheckedChanged(sender As Object, e As EventArgs) Handles RadioButton4.CheckedChanged
        PictureBox1.Image = Image.FromFile("C:\Users\PC\Desktop\RadioBtnPicture\OliviaRodrigo.jpeg")
    End Sub

    Private Sub RadioButton5_CheckedChanged(sender As Object, e As EventArgs) Handles RadioButton5.CheckedChanged
        PictureBox1.Image = Image.FromFile("C:\Users\PC\Desktop\RadioBtnPicture\SamSmith.jpg")
    End Sub

    Private Sub RadioBtnPictures_Load(sender As Object, e As EventArgs) Handles MyBase.Load
        Me.BackColor = Color.LightCyan
    End Sub
End Class