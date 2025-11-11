Public Class RadioBtnCheck2
    Private Sub SpeacialBtn_CheckedChanged(sender As Object, e As EventArgs) Handles SpeacialBtn.CheckedChanged
        PictureBox1.Enabled = True
        DelightBtn.Checked = False
        SupremeBtn.Checked = False
        PriceTextBox.Text = "550"
        QuantityTextBox.Text = "3"
        ItemTextBox.Text = Label1.Text
    End Sub
    Private Sub DelightBtn_CheckedChanged(sender As Object, e As EventArgs) Handles DelightBtn.CheckedChanged
        PictureBox2.Enabled = True
        SupremeBtn.Checked = False
        SupremeBtn.Checked = False
        PriceTextBox.Text = "500"
        QuantityTextBox.Text = "2"
        ItemTextBox.Text = Label2.Text
    End Sub

    Private Sub SupremeBtn_CheckedChanged(sender As Object, e As EventArgs) Handles SupremeBtn.CheckedChanged
        PictureBox3.Enabled = True
        DelightBtn.Checked = False
        SpeacialBtn.Checked = False
        PriceTextBox.Text = "600"
        QuantityTextBox.Text = "1"
        ItemTextBox.Text = Label3.Text
    End Sub

    Private Sub SubmitBtn_Click(sender As Object, e As EventArgs) Handles SubmitBtn.Click
        SubmitDisplay.Show()
    End Sub
End Class